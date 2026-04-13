<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI 訊息解析引擎 - 測試環境</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f8; color: #333; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { font-size: 20px; border-bottom: 2px solid #0056b3; padding-bottom: 10px; margin-bottom: 20px; color: #0056b3; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #0056b3; color: white; border: none; padding: 10px 20px; cursor: pointer; border-radius: 4px; font-size: 16px; }
        button:hover { background-color: #004494; }
        button:disabled { background-color: #cccccc; cursor: not-allowed; }
        .result-container { margin-top: 30px; padding: 15px; background: #e9ecef; border-radius: 4px; border: 1px solid #ced4da; }
        .result-container h3 { margin-top: 0; font-size: 16px; }
        pre { white-space: pre-wrap; word-wrap: break-word; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <h1>AI 訊息解析與自動建單測試</h1>
    
    <div class="form-group">
        <label for="applicantName">申請人姓名</label>
        <input type="text" id="applicantName" value="管理員測試" placeholder="請輸入申請人姓名">
    </div>

    <div class="form-group">
        <label for="messageContent">通訊軟體原始訊息</label>
        <textarea id="messageContent" rows="5" placeholder="請將 LINE 或口頭告知的需求貼在此處... (例如：下週五早上9點，大區要一台遊覽車從台中會所出發，目的地是桃園機場，大約30人)"></textarea>
    </div>

    <button id="submitBtn" onclick="sendTestRequest()">發送解析請求</button>

    <div class="result-container" id="resultBlock" style="display: none;">
        <h3>系統回傳結果：</h3>
        <pre id="responseOutput"></pre>
    </div>
</div>

<script>
async function sendTestRequest() {
    const btn = document.getElementById('submitBtn');
    const output = document.getElementById('responseOutput');
    const resultBlock = document.getElementById('resultBlock');
    
    const applicantName = document.getElementById('applicantName').value.trim();
    const message = document.getElementById('messageContent').value.trim();

    if (!message) {
        alert('請輸入訊息內容！');
        return;
    }

    // 更新 UI 狀態
    btn.disabled = true;
    btn.innerText = 'AI 處理中，請稍候...';
    resultBlock.style.display = 'block';
    output.innerText = '連線至 API 中...';

    // 準備 JSON Payload
    const payload = {
        applicant_name: applicantName,
        message: message
    };

    try {
        // 發送 POST 請求至我們寫好的 API 端點
        // 注意路徑：對應我們在 index.php 設定的路由
        const response = await fetch('/admin/public/api/ticket/parse', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();
        
        // 將 JSON 格式化輸出以利閱讀
        output.innerText = JSON.stringify(data, null, 4);

    } catch (error) {
        output.innerText = '發生錯誤：\n' + error;
    } finally {
        // 恢復 UI 狀態
        btn.disabled = false;
        btn.innerText = '發送解析請求';
    }
}
</script>

</body>
</html>