<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>數位電子簽核系統 - 教會行政管理</title>
    <style>
        :root { --primary-color: #1a2b3c; --bg-color: #f7fafc; --border-color: #e2e8f0; }
        body { font-family: "Inter", "Microsoft JhengHei", sans-serif; background-color: var(--bg-color); margin: 0; padding: 15px; color: #2d3748; overscroll-behavior-y: none; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid var(--border-color); }
        .header { background: var(--primary-color); color: #fff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 18px; letter-spacing: 1px; }
        .content { padding: 20px; }
        .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .info-label { color: #718096; font-weight: 600; }
        .info-value { font-weight: bold; color: #1a202c; text-align: right; }
        
        .image-preview { width: 100%; border-radius: 4px; border: 1px solid var(--border-color); margin: 20px 0; display: block; }
        
        .sign-area { background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); margin-top: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #4a5568; }
        select, input[type="text"] { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 15px; box-sizing: border-box; }
        
        /* 簽名板專屬樣式 */
        .canvas-container { position: relative; width: 100%; margin-bottom: 10px; }
        canvas { 
            border: 1px solid var(--border-color); 
            border-radius: 4px; 
            background: #fff; 
            width: 100%; 
            height: 180px; 
            cursor: crosshair;
            touch-action: none; /* 關鍵：禁止手機端在畫布上觸發網頁捲動 */
        }
        .btn-clear { position: absolute; top: 10px; right: 10px; background: #edf2f7; border: 1px solid #cbd5e0; color: #4a5568; padding: 4px 8px; font-size: 12px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        
        button.btn-submit { background: #2b6cb0; color: white; border: none; padding: 15px; width: 100%; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        button.btn-submit:disabled { background: #cbd5e0; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>派車報價單數位簽核</h1>
    </div>
    <div class="content" id="appContent">
        <div style="text-align: center; padding: 30px; color: #718096;">讀取資料中...</div>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const token = urlParams.get('token');

// 簽名板全域變數
let canvas, ctx;
let isDrawing = false;
let hasSigned = false;

document.addEventListener('DOMContentLoaded', fetchApprovalData);

async function fetchApprovalData() {
    const contentDiv = document.getElementById('appContent');
    if (!token) {
        contentDiv.innerHTML = '<div style="text-align:center; padding:30px; color:#e53e3e; font-weight:bold;">錯誤：網址缺少安全憑證。</div>';
        return;
    }

    try {
        const response = await fetch('/admin/public/index.php/api/approval/get?token=' + token);
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            renderContent(result.data);
        } else {
            contentDiv.innerHTML = `<div style="text-align:center; padding:30px; color:#e53e3e; font-weight:bold;">${result.error || '無效的連結'}</div>`;
        }
    } catch (e) {
        contentDiv.innerHTML = '<div style="text-align:center; padding:30px; color:#718096;">連線異常，請檢查網路狀態。</div>';
    }
}

function renderContent(data) {
    const contentDiv = document.getElementById('appContent');
    
    let html = `
        <div class="info-row"><div class="info-label">系統單號</div><div class="info-value" style="font-family:monospace; color:#2b6cb0;">${data.ticket_no}</div></div>
        <div class="info-row"><div class="info-label">用車申請人</div><div class="info-value">${data.applicant_name}</div></div>
        <div class="info-row"><div class="info-label">指派廠商</div><div class="info-value">${data.vendor_name}</div></div>
        <div class="info-row" style="background:#fffaf0; border: 1px solid #feebc8; padding: 12px; margin-top: 10px; border-radius:4px;">
            <div class="info-label" style="color: #c05621;">報價總計</div>
            <div class="info-value" style="color: #c05621; font-size: 18px;">$ ${Number(data.amount).toLocaleString()}</div>
        </div>

        <h3 style="font-size: 15px; color: #4a5568; margin-top: 25px; border-left: 3px solid #2b6cb0; padding-left: 8px;">報價單附件</h3>
    `;

    const fileExt = data.quote_file_path.split('.').pop().toLowerCase();
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExt)) {
        html += `<img src="${data.quote_file_path}" class="image-preview" alt="報價單附件">`;
    } else {
        html += `<a href="${data.quote_file_path}" target="_blank" style="display:block; padding:15px; background:#edf2f7; text-align:center; text-decoration:none; color:#2b6cb0; font-weight:bold; border-radius:4px; border:1px solid #cbd5e0; margin:15px 0;">點擊下載 PDF 報價單</a>`;
    }

    if (data.approval_status === 'approved') {
        html += `
            <div class="sign-area" style="background:#f0fff4; border-color:#9ae6b4; text-align:center;">
                <h3 style="color:#22543d; margin-top:0;">單據已核准並訂車完成</h3>
                <div style="font-size:14px; color:#276749;">核准人：${data.role_name} - ${data.approver_name}</div>
            </div>
        `;
        contentDiv.innerHTML = html;
    } else {
        html += `
            <div class="sign-area">
                <h3 style="font-size: 15px; margin-top: 0; color: #1a2b3c;">數位手寫簽核區</h3>
                
                <div class="form-group">
                    <label>您的身分職稱</label>
                    <select id="roleName">
                        <option value="申請聯絡人">申請人 / 聯絡人</option>
                        <option value="區負責">區負責弟兄</option>
                        <option value="財務監督">財務監督</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>請於下方空白處簽名</label>
                    <div class="canvas-container">
                        <canvas id="signaturePad" width="600" height="250"></canvas>
                        <button class="btn-clear" onclick="clearCanvas()">清除重簽</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>正楷姓名 (辨識用途)</label>
                    <input type="text" id="approverName" placeholder="請輸入全名">
                </div>
                
                <button class="btn-submit" id="submitBtn" onclick="submitApproval()">確認無誤，同意報價並訂車</button>
            </div>
        `;
        contentDiv.innerHTML = html;
        initSignaturePad();
    }
}

// 簽名板初始化與繪圖邏輯
function initSignaturePad() {
    canvas = document.getElementById('signaturePad');
    ctx = canvas.getContext('2d');
    
    // 設定筆觸風格
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.strokeStyle = '#1a2b3c';

    // 取得精準座標的轉換函數
    function getPos(evt) {
        const rect = canvas.getBoundingClientRect();
        const clientX = evt.touches ? evt.touches[0].clientX : evt.clientX;
        const clientY = evt.touches ? evt.touches[0].clientY : evt.clientY;
        return {
            x: (clientX - rect.left) * (canvas.width / rect.width),
            y: (clientY - rect.top) * (canvas.height / rect.height)
        };
    }

    function startPosition(e) {
        isDrawing = true;
        hasSigned = true;
        const pos = getPos(e);
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
        if(e.touches) e.preventDefault(); // 阻止滾動
    }

    function endPosition(e) {
        isDrawing = false;
        ctx.beginPath();
        if(e.touches) e.preventDefault();
    }

    function draw(e) {
        if (!isDrawing) return;
        const pos = getPos(e);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
        if(e.touches) e.preventDefault(); // 阻止滾動
    }

    // 滑鼠事件
    canvas.addEventListener('mousedown', startPosition);
    canvas.addEventListener('mouseup', endPosition);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseout', endPosition);

    // 觸控事件 (加入 {passive: false} 以確保 preventDefault 生效)
    canvas.addEventListener('touchstart', startPosition, {passive: false});
    canvas.addEventListener('touchend', endPosition, {passive: false});
    canvas.addEventListener('touchmove', draw, {passive: false});
}

function clearCanvas() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    hasSigned = false;
}

async function submitApproval() {
    const roleName = document.getElementById('roleName').value;
    const approverName = document.getElementById('approverName').value.trim();
    const btn = document.getElementById('submitBtn');

    if (!approverName) { alert('請輸入正楷姓名。'); return; }
    if (!hasSigned) { alert('請於簽名板完成手寫簽名。'); return; }
    if (!confirm('確認核准此筆報價？\n核准後將自動轉為已訂車狀態。')) return;

    btn.disabled = true;
    btn.innerText = '簽核憑證與圖檔傳輸中...';

    // 將 Canvas 轉換為 Base64 影像資料
    const signatureData = canvas.toDataURL('image/png');

    try {
        const response = await fetch('/admin/public/index.php/api/approval/sign', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                token: token, 
                role_name: roleName, 
                approver_name: approverName,
                signature_image: signatureData
            })
        });
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            alert('簽核成功！系統已將工單狀態自動變更為「已訂車」。');
            fetchApprovalData();
        } else {
            alert('簽核失敗：' + (result.error || '發生錯誤'));
            btn.disabled = false; btn.innerText = '確認無誤，同意報價並訂車';
        }
    } catch (e) {
        alert('連線異常，請檢查網路狀態後再試');
        btn.disabled = false; btn.innerText = '確認無誤，同意報價並訂車';
    }
}
</script>

</body>
</html>