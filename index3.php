<?php
/**
 * Backend Logic: สำหรับ PHP 5 โดยเฉพาะ
 * ป้องกันการพ่น Error และจัดการ Buffer ให้ JSON สะอาดที่สุด
 */
error_reporting(E_ALL);
ini_set('display_errors', 0); // ปิดการแสดง Error ไม่ให้กวน JSON

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    // ใช้ Output Buffering เพื่อดักเก็บขยะที่อาจหลุดออกมา
    ob_start(); 
    
    $userMsg = $_POST['message'];
    $url = "http://localhost:11434/api/generate";

    // ข้อมูลสำหรับส่งให้ Ollama
    $data = array(
        "model" => "phi3:mini", 
        "prompt" => "Instruction: Please answer in Thai language only. User: " . $userMsg,
        "stream" => false
    );

    $jsonData = json_encode($data);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
    // ตั้งค่า Timeout
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); 
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    // ล้างข้อมูลใน Buffer ทั้งหมดออกก่อนส่ง JSON จริง
    ob_end_clean(); 

    header('Content-Type: application/json; charset=utf-8');

    if ($response === false) {
        // ส่ง Error กลับในรูปแบบ JSON[cite: 1]
        echo json_encode(array('response' => 'CURL Error: ' . $curl_error));
    } else {
        $result = json_decode($response, true);
        
        // ตรวจสอบความถูกต้องของ JSON สำหรับ PHP 5[cite: 1]
        if ($result === null && json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(array('response' => 'Data Error: ไม่สามารถอ่านค่าจาก Ollama ได้'));
        } elseif (isset($result['error'])) {
            echo json_encode(array('response' => 'Ollama Error: ' . $result['error']));
        } else {
            // ตรวจสอบ Key 'response' จาก Ollama[cite: 1]
            $aiResponse = isset($result['response']) ? $result['response'] : 'ไม่มีคำตอบจาก AI';
            echo json_encode(array('response' => $aiResponse));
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
    <title>AI Local Chat (PHP 5 Compatible)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .chat-container { height: calc(100vh - 220px); }
        .message-user { background-color: #dcf8c6; align-self: flex-end; border-bottom-right-radius: 0; }
        .message-ai { background-color: #f0f0f0; align-self: flex-start; border-bottom-left-radius: 0; }
    </style>
</head>
<body class="bg-gray-100 font-sans">

<div class="max-w-4xl mx-auto p-4">
    <header class="text-center mb-6 py-4">
        <h1 class="text-3xl font-bold text-blue-600">AI Local Chat</h1>
        <p class="text-gray-500 text-sm">PHP 5 Optimized | Stop Button Enabled</p>
    </header>

    <div id="chat-box" class="chat-container overflow-y-auto bg-white rounded-xl shadow-lg p-6 flex flex-col space-y-4 mb-4 border border-gray-200">
        <div class="message-ai p-3 px-4 rounded-2xl max-w-[85%] shadow-sm text-gray-800">
            สวัสดีครับคุณต้า! ระบบ PHP 5 พร้อมใช้งานแล้วครับ
        </div>
    </div>

    <div class="flex gap-2 items-center bg-white p-2 rounded-2xl shadow-md border border-gray-200">
        <input type="text" id="user-input" 
               class="flex-1 p-3 px-4 focus:outline-none bg-transparent" 
               placeholder="พิมพ์คำถามของคุณที่นี่..." 
               onkeypress="if(event.key === 'Enter') sendMessage()">
        
        <button onclick="sendMessage()" id="send-btn"
                class="bg-blue-600 text-white px-6 py-3 rounded-xl hover:bg-blue-700 transition-all font-semibold active:scale-95">
            ส่ง
        </button>

        <button onclick="stopProcessing()" id="stop-btn"
                class="hidden bg-red-500 text-white px-6 py-3 rounded-xl hover:bg-red-600 transition-all font-semibold active:scale-95">
            หยุด
        </button>
    </div>
</div>

<script>
var controller; // ใช้ var เพื่อความปลอดภัยใน Browser เก่า[cite: 1]

async function sendMessage() {
    var input = document.getElementById('user-input');
    var chatBox = document.getElementById('chat-box');
    var sendBtn = document.getElementById('send-btn');
    var stopBtn = document.getElementById('stop-btn');
    var message = input.value.trim();

    if (!message) return;

    // สร้าง AbortController สำหรับหยุดประมวลผล[cite: 1]
    if (window.AbortController) {
        controller = new AbortController();
        var signal = controller.signal;
    }

    appendMessage('user', message);
    input.value = '';
    
    sendBtn.classList.add('hidden');
    stopBtn.classList.remove('hidden');
    
    var aiMessageDiv = appendMessage('ai', 'กำลังประมวลผล...');

    try {
        var fetchOptions = {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'message=' + encodeURIComponent(message)
        };

        if (signal) fetchOptions.signal = signal; // ใส่ signal ถ้า Browser รองรับ[cite: 1]

        var response = await fetch('', fetchOptions);

        // ตรวจสอบ Content-Type ป้องกัน HTML หลุดมา[cite: 1]
        var contentType = response.headers.get("content-type");
        if (!contentType || contentType.indexOf("application/json") === -1) {
            var rawText = await response.text();
            throw new Error("Server ไม่ได้ส่ง JSON กลับมา: " + rawText.substring(0, 50));
        }

        var data = await response.json();
        aiMessageDiv.innerText = data.response;

    } catch (error) {
        if (error.name === 'AbortError') {
            aiMessageDiv.innerText = '⚠️ การประมวลผลถูกหยุดโดยคุณต้า';
            aiMessageDiv.classList.add('text-orange-500');
        } else {
            aiMessageDiv.innerText = 'เกิดข้อผิดพลาด: ' + error.message;
            aiMessageDiv.classList.add('text-red-500');
        }
    } finally {
        sendBtn.classList.remove('hidden');
        stopBtn.classList.add('hidden');
        chatBox.scrollTop = chatBox.scrollHeight;
    }
}

function stopProcessing() {
    if (controller) {
        controller.abort(); // ตัดการเชื่อมต่อทันที[cite: 1]
    }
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