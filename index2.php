<?php
/**
 * Backend Logic: จัดการการเชื่อมต่อกับ Ollama API
 * ส่วนนี้จะทำงานเมื่อมีการส่งคำถามมาจาก JavaScript (POST Message)
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $userMsg = $_POST['message'];
    $url = "http://localhost:11434/api/generate";

    // ข้อมูลสำหรับส่งให้ AI
    $data = [
        "model" => "phi3:mini", //
        //"prompt" => $userMsg,
		"prompt" => "Instruction: Please answer in Thai language only. Do not use English explanation. User: " . $userMsg,
        "stream" => false
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    // ตั้งเวลา Timeout เพื่อไม่ให้ PHP ค้างถ้าระบบประมวลผลนาน
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    header('Content-Type: application/json');

    if ($response === false) {
        // กรณีเชื่อมต่อ Ollama ไม่ได้ (เช่น ลืมเปิดโปรแกรม)
        echo json_encode(['response' => 'PHP Error: ' . $curl_error]);
    } else {
        $result = json_decode($response, true);
        if (isset($result['error'])) {
            // กรณีชื่อ Model ผิด หรือ Ollama มีปัญหาภายใน
            echo json_encode(['response' => 'Ollama Error: ' . $result['error']]);
        } else {
            // กรณีสำเร็จ ส่งคำตอบกลับไป
            echo json_encode(['response' => $result['response']]);
        }
    }
    exit; // จบการทำงานของ PHP สำหรับส่วน API
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Local Chat (Ollama)</title>
    <!-- ใช้ Tailwind CSS สำหรับ UI -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .chat-container { height: calc(100vh - 200px); }
        .message-user { background-color: #dcf8c6; align-self: flex-end; border-bottom-right-radius: 0; }
        .message-ai { background-color: #f0f0f0; align-self: flex-start; border-bottom-left-radius: 0; }
    </style>
</head>
<body class="bg-gray-100 font-sans">

<div class="max-w-4xl mx-auto p-4">
    <header class="text-center mb-6 py-4">
        <h1 class="text-3xl font-bold text-blue-600">AI Local Chat</h1>
        <p class="text-gray-500 text-sm">เชื่อมต่อผ่าน LAN | โมเดล: Phi-3-mini</p>
    </header>

    <!-- ช่องแสดงแชท -->
    <div id="chat-box" class="chat-container overflow-y-auto bg-white rounded-xl shadow-lg p-6 flex flex-col space-y-4 mb-4 border border-gray-200">
        <div class="message-ai p-3 px-4 rounded-2xl max-w-[85%] shadow-sm text-gray-800">
            สวัสดีครับ! ผมคือ AI ประจำวง LAN มีอะไรให้ช่วยไหมครับ?
        </div>
    </div>

    <!-- กล่องกรอกข้อความ -->
    <div class="flex gap-2 items-center bg-white p-2 rounded-2xl shadow-md border border-gray-200">
        <input type="text" id="user-input" 
               class="flex-1 p-3 px-4 focus:outline-none bg-transparent" 
               placeholder="พิมพ์คำถามของคุณที่นี่..." 
               onkeypress="if(event.key === 'Enter') sendMessage()">
        <button onclick="sendMessage()" id="send-btn"
                class="bg-blue-600 text-white px-6 py-3 rounded-xl hover:bg-blue-700 transition-all font-semibold active:scale-95">
            ส่ง
        </button>
    </div>
</div>

<script>
/**
 * JavaScript Logic: ควบคุมการโต้ตอบหน้าเว็บ
 */
async function sendMessage() {
    const input = document.getElementById('user-input');
    const chatBox = document.getElementById('chat-box');
    const sendBtn = document.getElementById('send-btn');
    const message = input.value.trim();

    if (!message) return;

    // 1. เพิ่มข้อความผู้ใช้ลงในหน้าจอ
    appendMessage('user', message);
    input.value = '';
    
    // 2. สถานะกำลังรอ AI
    sendBtn.disabled = true;
    sendBtn.classList.add('bg-gray-400');
    const aiMessageDiv = appendMessage('ai', '...');

    try {
        // 3. ยิงข้อมูลไปที่ PHP ตัวเอง
        const response = await fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'message=' + encodeURIComponent(message)
        });

        if (!response.ok) throw new Error('Network response was not ok');

        const data = await response.json();
        
        // 4. แสดงผลลัพธ์จาก AI
        aiMessageDiv.innerText = data.response;
    } catch (error) {
        aiMessageDiv.innerText = 'เกิดข้อผิดพลาด: ' + error.message;
        aiMessageDiv.classList.add('text-red-500');
    } finally {
        sendBtn.disabled = false;
        sendBtn.classList.remove('bg-gray-400');
        chatBox.scrollTop = chatBox.scrollHeight;
    }
}

function appendMessage(role, text) {
    const chatBox = document.getElementById('chat-box');
    const div = document.createElement('div');
    div.className = `p-3 px-4 rounded-2xl max-w-[85%] shadow-sm ${role === 'user' ? 'message-user' : 'message-ai'}`;
    div.innerText = text;
    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
    return div;
}
</script>

</body>
</html>