<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIP 訂車人管理 - 教會行政管理系統</title>
    <style>
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: #f4f6f8; margin: 0; padding: 15px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; flex-wrap: wrap; gap: 15px; }
        h1 { font-size: 20px; color: #2c3e50; margin: 0; }
        
        .container { background: #fff; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; overflow: hidden; }
        
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 15px; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 15px; vertical-align: middle; }
        .data-table th { background-color: #f8fafc; color: #4a5568; font-weight: 600; }
        
        .data-table tr:hover { background-color: #f8fafc; }
        
        /* 商務色調按鈕 */
        .btn-primary { padding: 8px 16px; background: #2c3e50; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        .btn-primary:hover { background: #1a202c; }
        .btn-secondary { background-color: #4a5568; }
        .btn-secondary:hover { background-color: #2d3748; }
        .btn-vip { background-color: #ed8936; }
        .btn-vip:hover { background-color: #dd6b20; }
        
        .btn-copy { background-color: #2b6cb0; color: #fff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 8px 12px; border-radius: 4px; display: inline-block; cursor: pointer; border: none; transition: background 0.2s; }
        .btn-copy:hover { background-color: #2c5282; }

        .stat-badge { background: #e2e8f0; color: #4a5568; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<div class="header">
    <h1>VIP 訂車人管理 (CRM)</h1>
    <div style="display: flex; gap: 10px;">
        <button onclick="generateNewVIP()" class="btn-primary btn-vip">產生新專屬入口連結</button>
        <a href="/admin/public/index.php/admin/tickets" class="btn-primary btn-secondary">返回工單管理列表</a>
    </div>
</div>

<div class="container">
    <div id="loadingMsg" style="text-align: center; padding: 40px; color: #718096; font-size: 14px;">系統正在檢索申請人資料，請稍候...</div>
    <table class="data-table" id="dataTable" style="display: none;">
        <thead>
            <tr>
                <th>VIP 申請人 / 單位名稱</th>
                <th>累計派車紀錄</th>
                <th>最後建單日期</th>
                <th style="width: 150px; text-align: center;">管理操作</th>
            </tr>
        </thead>
        <tbody id="listBody"></tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', fetchApplicants);

async function fetchApplicants() {
    try {
        const response = await fetch('/admin/public/index.php/api/requesters/list');
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            document.getElementById('loadingMsg').style.display = 'none';
            document.getElementById('dataTable').style.display = 'table';
            
            const tbody = document.getElementById('listBody');
            tbody.innerHTML = '';
            
            if(result.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:40px; color:#718096;">資料庫中尚無任何申請人紀錄。</td></tr>';
                return;
            }
            
            result.data.forEach(app => {
                const dateStr = app.last_ticket_date ? app.last_ticket_date.substring(0, 10) : '無紀錄';
                tbody.innerHTML += `
                    <tr>
                        <td><strong style="color:#1a2b3c; font-size:16px;">${app.applicant_name}</strong></td>
                        <td><span class="stat-badge">累計 ${app.ticket_count} 次</span></td>
                        <td style="color:#718096; font-size:14px;">${dateStr}</td>
                        <td style="text-align: center;">
                            <button class="btn-copy" onclick="copyVipLink('${app.applicant_name}', '${app.vip_url}')">複製專屬網址</button>
                        </td>
                    </tr>
                `;
            });
        }
    } catch (e) {
        document.getElementById('loadingMsg').innerText = '系統連線異常，請檢查伺服器狀態。';
    }
}

function copyVipLink(name, url) {
    const copyText = `您好，這是您的專屬派車服務大廳網址：\n${url}\n\n您隨時可在此查詢派車進度，或快速送出新需求。`;
    
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(copyText).then(() => {
            alert(`已成功複製【${name}】的專屬網址，您可直接貼上並發送給對方。`);
        }).catch(() => {
            prompt(`已產生網址。請手動複製以下訊息並發送給【${name}】：`, copyText);
        });
    } else {
        prompt(`已產生網址。請手動複製以下訊息並發送給【${name}】：`, copyText);
    }
}

async function generateNewVIP() {
    const applicantName = prompt('請輸入欲建立專屬入口的「申請人/單位名稱」：\n(若該對象為首次建單，系統將自動為其初始化入口)');
    if (!applicantName || applicantName.trim() === '') return;

    try {
        const response = await fetch('/admin/public/index.php/api/requester/generate_link', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ applicant_name: applicantName.trim() })
        });
        const result = await response.json();
        
        if (response.ok && result.status === 'success') {
            copyVipLink(applicantName.trim(), result.url);
            fetchApplicants(); // 重新整理列表以更新最新資料
        } else { 
            alert('專屬網址產生失敗：' + (result.error || '未知錯誤')); 
        }
    } catch(e) { 
        alert('系統連線異常，請確認 API 設定。'); 
    }
}
</script>

</body>
</html>