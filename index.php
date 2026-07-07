<?php
/**
 * Backend Logic สำหรับ PHP 5 (XAMPP Optimized)
 * แก้ไขปัญหา Server Error โดยการล้าง Output Buffer ก่อนส่ง JSON
 */
error_reporting(0); // ปิดการแสดง Error เพื่อป้องกันไม่ให้ข้อความอื่นปนไปกับ JSON
ini_set('display_errors', 0); 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    // ล้างข้อมูลที่อาจถูกแสดงผลออกมาก่อนหน้านี้ (เช่นช่องว่างหรือ BOM)
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $userMsg = $_POST['message'];
    // เปลี่ยน localhost เป็น 127.0.0.1 เพื่อความชัวร์ใน XAMPP Windows
    $url = "http://127.0.0.1:11434/api/generate";

    $data = array(
        "model" => "phi3:mini", 
        "prompt" => "คำสั่งเด็ดขาด: จงตอบเป็นภาษาไทยเท่านั้น ห้ามมีภาษาอังกฤษปนมาแม้แต่คำเดียว หากมีศัพท์เทคนิคให้ทับศัพท์เป็นภาษาไทย ห้ามอธิบายเป็นภาษาอังกฤษ ข้อความจากผู้ใช้: " . $userMsg,
        "stream" => false,
        "options" => array(
            "temperature" => 0.1 
        )
    );

    $jsonData = json_encode($data);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
    
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); 
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // ส่ง Header เป็น JSON ทันที
    header('Content-Type: application/json; charset=utf-8');

    if ($response === false) {
        echo json_encode(array('response' => 'CURL Error: ' . $curl_error));
    } elseif ($httpCode !== 200) {
        echo json_encode(array('response' => 'Server Error: Ollama ตอบกลับด้วยรหัส ' . $httpCode));
    } else {
        $result = json_decode($response, true);
        
        if ($result === null) {
            echo json_encode(array('response' => 'Data Error: ไม่สามารถอ่านค่าจาก Ollama ได้'));
        } else {
            $aiResponse = isset($result['response']) ? $result['response'] : 'ไม่มีคำตอบจาก AI';
            
            // รองรับ JSON_UNESCAPED_UNICODE สำหรับ PHP 5.4+
            if (defined('JSON_UNESCAPED_UNICODE')) {
                echo json_encode(array('response' => $aiResponse), JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(array('response' => $aiResponse));
            }
        }
    }
    exit; 
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Local Chat (PHP 5 Fixed)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .chat-container { height: calc(100vh - 220px); }
        .message-user { background-color: #dcf8c6; align-self: flex-end; border-bottom-right-radius: 0; }
        .message-ai { background-color: #f0f0f0; align-self: flex-start; border-bottom-left-radius: 0; white-space: pre-wrap; }
    </style>
</head>
<body class="bg-gray-100 font-sans">

<div class="max-w-4xl mx-auto p-4">
    <header class="text-center mb-6 py-4">
        <h1 class="text-3xl font-bold text-blue-600">AI Local Chat</h1>
        <p class="text-gray-500 text-sm">PHP 5 & XAMPP Compatible</p>
    </header>

    <div id="chat-box" class="chat-container overflow-y-auto bg-white rounded-xl shadow-lg p-6 flex flex-col space-y-4 mb-4 border border-gray-200">
        <div class="message-ai p-3 px-4 rounded-2xl max-w-[85%] shadow-sm text-gray-800">สวัสดี</div>
    </div>

    <div class="flex gap-2 items-center bg-white p-2 rounded-2xl shadow-md border border-gray-200">
        <input type="text" id="user-input" 
               class="flex-1 p-3 px-4 focus:outline-none bg-transparent" 
               placeholder="พิมพ์คำถามที่นี่..." 
               onkeypress="if(event.key === 'Enter') sendMessage()">
        
        <button onclick="sendMessage()" id="send-btn"
                class="bg-blue-600 text-white px-6 py-3 rounded-xl hover:bg-blue-700 transition-all font-semibold">
            ส่ง
        </button>

        <button onclick="stopProcessing()" id="stop-btn"
                class="hidden bg-red-500 text-white px-6 py-3 rounded-xl hover:bg-red-600 transition-all font-semibold">
            หยุด
        </button>
    </div>
</div>

<script>
var controller;

async function sendMessage() {
    var input = document.getElementById('user-input');
    var chatBox = document.getElementById('chat-box');
    var sendBtn = document.getElementById('send-btn');
    var stopBtn = document.getElementById('stop-btn');
    var message = input.value.trim();

    if (!message) return;

    if (window.AbortController) {
        controller = new AbortController();
    }

    appendMessage('user', message);
    input.value = '';
    
    sendBtn.classList.add('hidden');
    stopBtn.classList.remove('hidden');
    
    var aiMessageDiv = appendMessage('ai', 'กำลังประมวลผล...');

    try {
        var response = await fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'message=' + encodeURIComponent(message),
            signal: controller ? controller.signal : null
        });

        // ตรวจสอบว่า Response เป็น JSON หรือไม่
        var contentType = response.headers.get("content-type");
        if (!contentType || contentType.indexOf("application/json") === -1) {
            var errorText = await response.text();
            throw new Error("Server ส่งค่ากลับไม่ใช่ JSON: " + errorText.substring(0, 100));
        }

        var data = await response.json();
        aiMessageDiv.innerText = data.response;

    } catch (error) {
        if (error.name === 'AbortError') {
            aiMessageDiv.innerText = '⚠️ การประมวลผลถูกหยุด';
        } else {
            aiMessageDiv.innerText = 'เกิดข้อผิดพลาด: ' + error.message;
        }
    } finally {
        sendBtn.classList.remove('hidden');
        stopBtn.classList.add('hidden');
        chatBox.scrollTop = chatBox.scrollHeight;
    }
}

function stopProcessing() {
    if (controller) controller.abort();
}

function appendMessage(role, text) {
    var chatBox = document.getElementById('chat-box');
    var div = document.createElement('div');
    div.className = 'p-3 px-4 rounded-2xl max-w-[85%] shadow-sm ' + (role === 'user' ? 'message-user' : 'message-ai');
    div.innerText = text;
    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
    return div;
}
</script>

</body>
</html>