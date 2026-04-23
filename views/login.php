<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系統登入 - 復興大樓修繕管理系統</title>
    <style>
        body { font-family: "Segoe UI", sans-serif; background: #f4f6f8; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 40px 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 350px; border-top: 5px solid #2c3e50; }
        h1 { margin: 0 0 20px 0; color: #2c3e50; font-size: 22px; text-align: center; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #4a5568; font-size: 14px; }
        input { width: 100%; padding: 12px; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; font-size: 15px; }
        button { width: 100%; padding: 12px; background: #2c3e50; color: white; border: none; border-radius: 4px; font-weight: bold; font-size: 16px; cursor: pointer; }
        button:hover { background: #1a252f; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>修繕管理系統登入</h1>
        <form id="loginForm">
            <div class="form-group">
                <label>帳號</label>
                <input type="text" id="username" required>
            </div>
            <div class="form-group">
                <label>密碼</label>
                <input type="password" id="password" required>
            </div>
            <button type="submit">登 入</button>
        </form>
    </div>

    <script>
        document.getElementById('loginForm').onsubmit = async (e) => {
            e.preventDefault();
            const res = await fetch('/admin/public/index.php/api/login', {
                method: 'POST', headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    username: document.getElementById('username').value,
                    password: document.getElementById('password').value
                })
            });
            const result = await res.json();
            if (res.ok && result.status === 'success') {
                window.location.href = '/admin/public/index.php/admin/facility';
            } else {
                alert('登入失敗：帳號或密碼錯誤');
            }
        };
    </script>
</body>
</html>