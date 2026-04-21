<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>數位電子簽核系統 - 教會行政管理</title>
    <style>
        :root { --primary-color: #1a2b3c; --bg-color: #f7fafc; --border-color: #e2e8f0; }
        body { font-family: "Inter", "Microsoft JhengHei", sans-serif; background-color: var(--bg-color); margin: 0; padding: 15px; color: #2d3748; overscroll-behavior-y: none; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); overflow: hidden; border: 1px solid var(--border-color); }
        .header { background: var(--primary-color); color: #fff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 18px; letter-spacing: 1px; font-weight: normal; }
        .content { padding: 20px; }
        
        .info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .info-label { color: #718096; font-weight: 600; }
        .info-value { font-weight: bold; color: #1a202c; text-align: right; }
        
        .amount-box { background: #f8fafc; border: 1px solid var(--border-color); padding: 15px; margin-top: 15px; border-radius: 4px; display: flex; justify-content: space-between; align-items: center; }
        .amount-label { color: #4a5568; font-weight: bold; }
        .amount-value { color: #2b6cb0; font-size: 20px; font-weight: bold; font-family: monospace; }
        
        .image-preview { width: 100%; border-radius: 4px; border: 1px solid var(--border-color); margin: 15px 0; display: block; box-sizing: border-box; }
        .pdf-link { display: block; padding: 15px; background: #edf2f7; text-align: center; text-decoration: none; color: #2b6cb0; font-weight: bold; border-radius: 4px; border: 1px solid #cbd5e0; margin: 15px 0; }
        .pdf-link:hover { background: #e2e8f0; }
        
        .sign-area { background: #fff; padding: 20px; border-radius: 4px; border: 1px solid var(--border-color); margin-top: 25px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #4a5568; }
        select, input[type="text"] { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 15px; box-sizing: border-box; background: #f8fafc; }
        select:focus, input[type="text"]:focus { outline: none; border-color: #2b6cb0; background: #fff; }
        
        .canvas-container { position: relative; width: 100%; margin-bottom: 10px; }
        canvas { 
            border: 1px dashed #cbd5e0; 
            border-radius: 4px; 
            background: #fff; 
            width: 100%; 
            height: 200px; 
            cursor: crosshair;
            touch-action: none;
        }
        .btn-clear { position: absolute; top: 10px; right: 10px; background: #edf2f7; border: 1px solid #cbd5e0; color: #4a5568; padding: 4px 8px; font-size: 12px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        
        button.btn-submit { background: #2c3e50; color: white; border: none; padding: 15px; width: 100%; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; transition: background 0.2s; margin-top: 10px; }
        button.btn-submit:hover { background: #1a252f; }
        button.btn-submit:disabled { background: #cbd5e0; cursor: not-allowed; }
        
        .section-title { font-size: 14px; color: #4a5568; margin-top: 25px; border-left: 3px solid #2c3e50; padding-left: 8px; font-weight: bold; }
        
        .status-completed { background: #f0fff4; border: 1px solid #9ae6b4; padding: 20px; text-align: center; border-radius: 4px; margin-top: 20px; }
        .status-completed h3 { color: #22543d; margin-top: 0; font-size: 16px; }
        .status-completed div { font-size: 14px; color: #276749; line-height: 1.5; }

        /* 新增：VIP 大廳返回按鈕樣式 */
        .btn-vip-return { display: block; background: #ed8936; color: white; text-align: center; padding: 15px; border-radius: 4px; text-decoration: none; font-weight: bold; margin-top: 20px; transition: background 0.2s; font-size: 15px; border: 1px solid #dd6b20; }
        .btn-vip-return:hover { background: #dd6b20; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>派車報價單數位簽核</h1>
    </div>
    <div class="content" id="appContent">
        <div style="text-align: center; padding: 40px; color: #718096; font-size: 14px;">讀取資料中...</div>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const token = urlParams.get('token');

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
    const details = data.details || {};
    const pName = details.project_name ? details.project_name : '(一般工單)';
    
    // 生成 VIP 返回按鈕 HTML
    const vipReturnBtn = data.vip_url ? `<a href="${data.vip_url}" class="btn-vip-return">[ 返回【${data.applicant_name}】的專屬服務大廳 ]</a>` : '';
    
    let html = `
        <div class="info-row"><div class="info-label">專案名稱</div><div class="info-value" style="color:#2c3e50;">${pName}</div></div>
        <div class="info-row"><div class="info-label">用車申請人</div><div class="info-value">${data.applicant_name}</div></div>
        <div class="info-row"><div class="info-label">指派廠商</div><div class="info-value">${data.vendor_name}</div></div>
        <div class="info-row"><div class="info-label">用車日期</div><div class="info-value">${details.start_date || '未設定'}</div></div>
        
        <div class="amount-box">
            <div class="amount-label">報價總計</div>
            <div class="amount-value">TWD ${Number(data.amount).toLocaleString()}</div>
        </div>

        <div class="section-title">廠商報價單附件</div>
    `;

    const fileExt = data.quote_file_path.split('.').pop().toLowerCase();
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExt)) {
        html += `<img src="${data.quote_file_path}" class="image-preview" alt="報價單附件">`;
    } else {
        html += `<a href="${data.quote_file_path}" target="_blank" class="pdf-link">[ 點擊開啟 PDF 報價單 ]</a>`;
    }

    if (data.approval_status === 'approved') {
        html += `
            <div class="status-completed">
                <h3>[ 單據已完成核准 ]</h3>
                <div>核准人員：${data.role_name} - ${data.approver_name}</div>
                <div>系統已通知管理員進行後續派車作業。</div>
            </div>
            ${vipReturnBtn}
        `;
        contentDiv.innerHTML = html;
    } else {
        html += `
            <div class="sign-area">
                <div style="font-size:15px; font-weight:bold; color:#1a2b3c; margin-bottom:20px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">電子數位簽核區</div>
                
                <div class="form-group">
                    <label>簽核身分職稱</label>
                    <select id="roleName">
                        <option value="申請聯絡人">申請人 / 聯絡人</option>
                        <option value="區負責">區負責弟兄</option>
                        <option value="財務監督">財務監督</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>請於下方空白處手寫簽名</label>
                    <div class="canvas-container">
                        <canvas id="signaturePad" width="600" height="200"></canvas>
                        <button class="btn-clear" onclick="clearCanvas()">重新簽名</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>正楷姓名 (辨識用途)</label>
                    <input type="text" id="approverName" value="${data.applicant_name}" placeholder="請輸入全名">
                </div>
                
                <button class="btn-submit" id="submitBtn" onclick="submitApproval()">確認無誤並同意報價</button>
            </div>
            ${vipReturnBtn}
        `;
        contentDiv.innerHTML = html;
        initSignaturePad();
    }
}

function initSignaturePad() {
    canvas = document.getElementById('signaturePad');
    ctx = canvas.getContext('2d');
    
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.strokeStyle = '#1a2b3c';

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
        if(e.touches) e.preventDefault();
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
        if(e.touches) e.preventDefault();
    }

    canvas.addEventListener('mousedown', startPosition);
    canvas.addEventListener('mouseup', endPosition);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseout', endPosition);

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
    if (!confirm('確認核准此筆報價？\n核准後資料將無法撤銷。')) return;

    btn.disabled = true;
    btn.innerText = '資料傳輸中...';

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
            alert('簽核手續已完成！');
            fetchApprovalData(); // 重新讀取畫面，會自動顯示完成狀態並出現返回大廳的按鈕
        } else {
            alert('簽核失敗：' + (result.error || '發生錯誤'));
            btn.disabled = false; 
            btn.innerText = '確認無誤並同意報價';
        }
    } catch (e) {
        alert('連線異常，請檢查網路狀態');
        btn.disabled = false; 
        btn.innerText = '確認無誤並同意報價';
    }
}
</script>

</body>
</html>