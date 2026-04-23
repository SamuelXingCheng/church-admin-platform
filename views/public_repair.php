<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>復興大樓設施報修申請</title>
    <style>
        :root { --primary: #2c3e50; --bg: #f4f6f8; --text: #333; }
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: var(--bg); margin: 0; padding: 15px; color: var(--text); line-height: 1.6; }
        
        .container { max-width: 500px; margin: 10px auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border-top: 6px solid var(--primary); }
        
        .header { text-align: center; margin-bottom: 25px; }
        .header h1 { font-size: 20px; color: var(--primary); margin: 0 0 10px 0; }
        .header p { font-size: 13px; color: #718096; margin: 0; }

        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 14px; color: #4a5568; }
        
        input[type="text"], textarea { 
            width: 100%; padding: 14px; border: 1px solid #e2e8f0; border-radius: 6px; 
            box-sizing: border-box; font-size: 15px; transition: border-color 0.2s; 
            background-color: #fcfcfc;
        }
        input:focus, textarea:focus { outline: none; border-color: var(--primary); background-color: #fff; }

        .btn-submit { 
            width: 100%; padding: 15px; background: var(--primary); color: white; border: none; 
            border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; 
            transition: background 0.2s; margin-top: 10px;
        }
        .btn-submit:hover { background: #1a252f; }
        .btn-submit:disabled { background: #cbd5e0; cursor: not-allowed; }

        /* 成功畫面 */
        #successBox { display: none; text-align: center; padding: 40px 20px; }
        .success-icon { font-size: 50px; color: #38a169; margin-bottom: 15px; }
        .success-title { font-size: 22px; font-weight: bold; color: #2d3748; margin-bottom: 10px; }
        .success-text { color: #718096; font-size: 14px; }
    </style>
</head>
<body>

    <div class="container" id="formBox">
        <div class="header">
            <h1>復興大樓設施報修</h1>
            <p>如果您發現大樓設備損壞，請填寫下方資訊</p>
        </div>

        <form id="repairForm">
            <div class="form-group">
                <label>1. 報修位置</label>
                <input type="text" id="location" required placeholder="例如：3F男廁、B1停車場第15號車位">
            </div>

            <div class="form-group">
                <label>2. 損壞情況描述</label>
                <textarea id="description" rows="5" required placeholder="例如：洗手台漏水、燈管閃爍、門鎖損壞..."></textarea>
            </div>

            <div class="form-group">
                <label>3. 您的姓名或單位 (選填)</label>
                <input type="text" id="reporter" placeholder="方便維修人員聯繫確認">
            </div>

            <button type="submit" id="submitBtn" class="btn-submit">送出報修申請</button>
        </form>
    </div>

    <div class="container" id="successBox">
        <div class="success-icon">✓</div>
        <div class="success-title">提交成功</div>
        <div class="success-text">
            我們已收到您的報修申請。<br>
            管理人員將盡快指派人員前往查驗維修。<br>
            感謝您對大樓環境維護的協助！
        </div>
        <button onclick="location.reload()" class="btn-submit" style="background: #edf2f7; color: #4a5568; margin-top: 30px;">再次報修</button>
    </div>

    <script>
        document.getElementById('repairForm').onsubmit = async (e) => {
            e.preventDefault();
            
            const btn = document.getElementById('submitBtn');
            const location = document.getElementById('location').value.trim();
            const description = document.getElementById('description').value.trim();
            const reporter = document.getElementById('reporter').value.trim() || '熱心使用者';

            if (!location || !description) return;

            btn.disabled = true;
            btn.innerText = '正在上傳申請...';

            const payload = {
                location: location,
                description: description,
                reporter: reporter
            };

            try {
                const res = await fetch('/admin/public/index.php/api/public/repair/submit', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const result = await res.json();

                if (res.ok && result.status === 'success') {
                    document.getElementById('formBox').style.display = 'none';
                    document.getElementById('successBox').style.display = 'block';
                    window.scrollTo(0,0);
                } else {
                    alert('提交失敗：' + (result.error || '未知錯誤'));
                    btn.disabled = false;
                    btn.innerText = '送出報修申請';
                }
            } catch (err) {
                alert('系統連線異常，請稍後再試。');
                btn.disabled = false;
                btn.innerText = '送出報修申請';
            }
        };
    </script>
</body>
</html>