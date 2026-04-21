<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>專屬派車服務大廳</title>
    <style>
        :root { --primary: #2c3e50; --secondary: #4a5568; --highlight: #2b6cb0; --bg: #f4f6f8; --border: #e2e8f0; --warning: #dd6b20; }
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: var(--bg); margin: 0; padding: 15px; color: #333; line-height: 1.5; }
        
        .header { background: var(--primary); color: white; padding: 20px; text-align: center; border-radius: 4px; margin-bottom: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .header h1 { margin: 0; font-size: 18px; letter-spacing: 1px; }
        .header p { margin: 5px 0 0 0; font-size: 13px; color: #cbd5e0; }
        
        .tabs { display: flex; margin-bottom: 15px; background: #fff; border-radius: 4px; overflow: hidden; border: 1px solid var(--border); }
        .tab { flex: 1; text-align: center; padding: 12px; cursor: pointer; font-weight: bold; font-size: 14px; color: var(--secondary); background: #f8fafc; }
        .tab.active { background: #fff; color: var(--highlight); border-bottom: 3px solid var(--highlight); }
        
        .card { background: #fff; padding: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid var(--border); border-left: 4px solid var(--primary); margin-bottom: 12px; }
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid #edf2f7; padding-bottom: 8px; margin-bottom: 10px; }
        
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #edf2f7; color: #4a5568; }
        .status-processing { background: #ebf8ff; color: #2b6cb0; }
        .status-confirmed { background: #c6f6d5; color: #22543d; }
        
        .info-row { display: flex; font-size: 14px; margin-bottom: 5px; }
        .info-label { width: 70px; color: #718096; flex-shrink: 0; }
        .info-value { font-weight: bold; color: #2d3748; }

        .btn-group { display: flex; gap: 8px; margin-top: 10px; }
        .btn-outline { background: #fff; border: 1px solid var(--highlight); color: var(--highlight); flex: 1; padding: 10px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; text-align: center; text-decoration: none; }
        .btn-approve { background: var(--warning); border: 1px solid var(--warning); color: #fff; flex: 1; padding: 10px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; text-align: center; text-decoration: none; }
        
        /* 明細視圖 */
        #detailView { display: none; background: #fff; border-radius: 4px; border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        .toolbar { background: #f8fafc; padding: 12px 15px; border-bottom: 1px solid var(--border); display: flex; align-items: center; }
        .btn-back { background: #fff; border: 1px solid #cbd5e0; color: #4a5568; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: bold; margin-right: 12px; }
        .detail-body { padding: 20px; }
        .detail-section-title { font-size: 15px; font-weight: bold; color: var(--primary); margin: 20px 0 10px 0; border-left: 4px solid var(--highlight); padding-left: 10px; }
        .itinerary-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .itinerary-table th { background: #f8fafc; text-align: left; padding: 10px; font-size: 13px; color: #718096; border-bottom: 2px solid var(--border); }
        .itinerary-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; font-size: 14px; }
        .step-time { color: var(--highlight); font-weight: bold; font-family: monospace; }
        .driver-card { background: #f0fff4; border: 1px solid #c6f6d5; padding: 15px; border-radius: 4px; margin-top: 10px; }

        .form-card { background: #fff; padding: 20px; border-radius: 4px; border: 1px solid var(--border); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--secondary); margin-bottom: 6px; }
        input[type="text"], input[type="date"], input[type="number"], textarea { width: 100%; padding: 12px; border: 1px solid #ced4da; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        button.btn-submit { background: var(--highlight); color: white; border: none; padding: 14px; width: 100%; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>

<div class="header">
    <h1 id="portalTitle">系統連線中...</h1>
    <p>派車進度查詢與快速申請系統</p>
</div>

<div id="mainTabs" class="tabs">
    <div class="tab active" onclick="switchTab('list')">[ 我的派車紀錄 ]</div>
    <div class="tab" onclick="switchTab('form')">[ 填寫新申請 ]</div>
</div>

<div id="listView">
    <div id="loadingMsg" style="text-align:center; padding:30px; color:#718096; font-size:14px;">資料載入中...</div>
    <div id="ticketsContainer"></div>
</div>

<div id="detailView">
    <div class="toolbar">
        <button class="btn-back" onclick="closeDetail()">[ 返回列表 ]</button>
        <span style="font-weight:bold; color:var(--primary); font-size:14px;">工單詳細內容</span>
    </div>
    <div class="detail-body" id="detailContent"></div>
</div>

<div id="formView" style="display: none;">
    <div class="form-card">
        <div style="font-weight:bold; color:var(--highlight); margin-bottom:20px; font-size:16px; border-bottom:1px solid #eee; padding-bottom:10px;">送出新派車需求</div>
        <div class="form-group"><label>專案名稱 (如: 夏季特會)</label><input type="text" id="fProject" placeholder="輸入行程或專案名稱"></div>
        <div style="display:flex; gap:10px;">
            <div class="form-group" style="flex:1;"><label>起始日期</label><input type="date" id="fStart"></div>
            <div class="form-group" style="flex:1;"><label>結束日期</label><input type="date" id="fEnd"></div>
        </div>
        <div style="display:flex; gap:10px;">
            <div class="form-group" style="flex:2;"><label>需求車型</label><input type="text" id="fPax" placeholder="如: 43人座"></div>
            <div class="form-group" style="flex:1;"><label>台數</label><input type="number" id="fCount" value="1" min="1"></div>
        </div>
        <div class="form-group"><label>行程摘要 (起迄點)</label><input type="text" id="fRoute" placeholder="例如：台中教會 往返 埔里培訓中心"></div>
        <div class="form-group"><label>其他備註</label><textarea id="fRemarks" rows="2" placeholder="如有特殊需求請在此註明"></textarea></div>
        <button class="btn-submit" onclick="submitRequest()" id="btnSubmit">確認送出申請</button>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const u = urlParams.get('u');
const s = urlParams.get('s');
let allTickets = [];

document.addEventListener('DOMContentLoaded', fetchTickets);

function switchTab(target) {
    const tabs = document.querySelectorAll('.tab');
    tabs[0].classList.toggle('active', target === 'list');
    tabs[1].classList.toggle('active', target === 'form');
    document.getElementById('listView').style.display = target === 'list' ? 'block' : 'none';
    document.getElementById('formView').style.display = target === 'form' ? 'block' : 'none';
    document.getElementById('detailView').style.display = 'none';
    document.getElementById('mainTabs').style.display = 'flex';
    if(target === 'list') fetchTickets();
}

async function fetchTickets() {
    try {
        const res = await fetch(`/admin/public/index.php/api/requester/list?u=${encodeURIComponent(u)}&s=${s}`);
        const result = await res.json();
        if (res.ok && result.status === 'success') {
            document.getElementById('portalTitle').innerText = `【${result.applicant}】專屬服務大廳`;
            allTickets = result.data;
            renderTickets(allTickets);
        } else {
            document.getElementById('listView').innerHTML = `<div style="text-align:center; color:#e53e3e; font-weight:bold; padding:30px;">${result.error || '驗證失敗'}</div>`;
        }
    } catch (e) { alert('網路連線異常'); }
}

function renderTickets(tickets) {
    const container = document.getElementById('ticketsContainer');
    document.getElementById('loadingMsg').style.display = 'none';
    container.innerHTML = '';
    
    if (tickets.length === 0) {
        container.innerHTML = '<div style="text-align:center; padding:40px; color:#718096; font-size:14px; background:#fff; border-radius:4px;">尚無派車申請紀錄</div>'; 
        return;
    }
    
    tickets.forEach(t => {
        const d = t.details;
        let statusText = '處理中'; let statusClass = 'status-pending';
        let showApproveBtn = false;

        if (t.status === 'approving') { 
            statusText = '待簽核報價'; statusClass = 'status-processing'; 
            showApproveBtn = true;
        } else if (t.status === 'approved') {
            statusText = '已收到報價'; statusClass = 'status-processing';
        } else if (t.status === 'confirmed' || t.status === 'closed') { 
            statusText = '已確認訂車'; statusClass = 'status-confirmed'; 
        }
        
        let approveBtnHtml = showApproveBtn ? `<a href="/admin/public/index.php/approve?token=${t.approval_token}" class="btn-approve">點此進行報價簽核</a>` : '';

        container.innerHTML += `
            <div class="card">
                <div class="card-header">
                    <strong style="color:#1a2b3c; font-size:15px;">${d.project_name || '一般行程'}</strong>
                    <span class="status-badge ${statusClass}">${statusText}</span>
                </div>
                <div class="info-row"><span class="info-label">用車日期</span><span class="info-value">${d.start_date}</span></div>
                <div class="info-row"><span class="info-label">需求數量</span><span class="info-value">${d.pax || '未填'} (共 ${d.bus_count} 台)</span></div>
                <div class="info-row"><span class="info-label">負責廠商</span><span class="info-value">${t.vendor_name || '詢價中'}</span></div>
                
                <div class="btn-group">
                    <button class="btn-outline" onclick="openDetail('${t.ticket_no}')">查看行程明細</button>
                    ${approveBtnHtml}
                </div>
            </div>
        `;
    });
}

function openDetail(ticketNo) {
    const t = allTickets.find(x => x.ticket_no === ticketNo);
    if (!t) return;
    const d = t.details;

    document.getElementById('listView').style.display = 'none';
    document.getElementById('mainTabs').style.display = 'none';
    const detailView = document.getElementById('detailView');
    detailView.style.display = 'block';

    let itineraryHtml = (d.itinerary && d.itinerary.length > 0) ? `
        <table class="itinerary-table">
            <thead><tr><th>時間</th><th>地點 / 動作</th></tr></thead>
            <tbody>
                ${d.itinerary.map(i => `<tr><td class="step-time">${i.time}</td><td><strong>${i.location}</strong><br><span style="font-size:12px; color:#718096;">${i.action || ''}</span></td></tr>`).join('')}
            </tbody>
        </table>` : '<div style="padding:15px; color:#718096; font-size:14px;">暫無詳細行程站點資訊</div>';

    let driverSection = (d.driver_name || d.license_plate) ? `
        <div class="detail-section-title">派車資訊</div>
        <div class="driver-card">
            <div class="info-row"><span class="info-label">司機姓名</span><span class="info-value">${d.driver_name || '安排中'}</span></div>
            <div class="info-row"><span class="info-label">聯絡電話</span><span class="info-value">${d.driver_phone || '安排中'}</span></div>
            <div class="info-row"><span class="info-label">車牌號碼</span><span class="info-value" style="color:var(--highlight);">${d.license_plate || '安排中'}</span></div>
        </div>` : '';

    // 明細頁面如果也是待簽核，同樣補上一顆簽核按鈕
    let bottomApproveBtn = (t.status === 'approving') ? `<a href="/admin/public/index.php/approve?token=${t.approval_token}" class="btn-approve" style="display:block; margin-top:20px;">[ 您有一份報價單待確認，點此前往簽核 ]</a>` : '';

    document.getElementById('detailContent').innerHTML = `
        <div class="info-row"><span class="info-label">系統單號</span><span class="info-value" style="font-family:monospace;">${t.ticket_no}</span></div>
        <div class="info-row"><span class="info-label">行程名稱</span><span class="info-value">${d.project_name || '一般行程'}</span></div>
        <div class="info-row"><span class="info-label">用車日期</span><span class="info-value">${d.start_date} ${d.end_date !== d.start_date ? '至 ' + d.end_date : ''}</span></div>
        <div class="info-row"><span class="info-label">車型數量</span><span class="info-value">${d.pax || '未填'} (${d.bus_count} 台)</span></div>
        <div class="info-row"><span class="info-label">備註事項</span><span class="info-value" style="color:#e53e3e;">${d.remarks || '無'}</span></div>
        <div class="detail-section-title">行程站點明細</div>
        ${itineraryHtml}
        ${driverSection}
        ${bottomApproveBtn}
    `;
    window.scrollTo(0, 0);
}

function closeDetail() {
    document.getElementById('detailView').style.display = 'none';
    document.getElementById('listView').style.display = 'block';
    document.getElementById('mainTabs').style.display = 'flex';
}

async function submitRequest() {
    const btn = document.getElementById('btnSubmit');
    btn.disabled = true; btn.innerText = '處理中...';
    try {
        const res = await fetch('/admin/public/index.php/api/requester/create', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                u: u, s: s,
                project_name: document.getElementById('fProject').value,
                start_date: document.getElementById('fStart').value,
                end_date: document.getElementById('fEnd').value || document.getElementById('fStart').value,
                pax: document.getElementById('fPax').value,
                bus_count: document.getElementById('fCount').value,
                route_summary: document.getElementById('fRoute').value,
                remarks: document.getElementById('fRemarks').value
            })
        });
        if (res.ok) {
            alert('申請已送出，行政人員將盡快處理您的派車需求。');
            document.querySelectorAll('input, textarea').forEach(el => el.value = '');
            switchTab('list');
        } else { alert('申請送出失敗，請檢查欄位。'); }
    } catch(e) { alert('網路連線異常'); }
    btn.disabled = false; btn.innerText = '確認送出申請';
}
</script>
</body>
</html>