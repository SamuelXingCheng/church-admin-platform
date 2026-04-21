<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>廠商專屬派車入口</title>
    <style>
        :root { --primary-color: #1a2b3c; --highlight-color: #2b6cb0; --bg-color: #f4f6f8; --border-color: #e2e8f0; }
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: var(--bg-color); margin: 0; padding: 15px; color: #333; }
        
        .header { background: var(--primary-color); color: white; padding: 20px; text-align: center; border-radius: 4px; margin-bottom: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .header h1 { margin: 0; font-size: 18px; letter-spacing: 1px; }
        .header p { margin: 5px 0 0 0; font-size: 13px; color: #cbd5e0; }
        
        /* 篩選列 */
        .filter-bar { background: #fff; padding: 15px; border-radius: 4px; margin-bottom: 15px; display: flex; gap: 10px; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid var(--border-color); }
        .filter-bar label { font-size: 14px; font-weight: 600; color: #4a5568; margin: 0; }
        .filter-bar input[type="date"] { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; color: #495057; background-color: #fff; flex: 1; max-width: 200px; }
        .btn-clear { background: #718096; color: white; padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: bold; }
        .btn-clear:hover { background: #4a5568; }

        /* 電腦版表格樣式 */
        .ticket-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 4px; overflow: hidden; display: none; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid var(--border-color); margin-bottom: 20px; }
        @media (min-width: 768px) { .ticket-table { display: table; } }
        .ticket-table th, .ticket-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 14px; vertical-align: middle; }
        .ticket-table th { background-color: #f8fafc; color: #4a5568; font-weight: 600; }
        
        .ticket-table th:nth-child(1), .ticket-table td:nth-child(1),
        .ticket-table th:nth-child(5), .ticket-table td:nth-child(5),
        .ticket-table th:nth-child(6), .ticket-table td:nth-child(6),
        .ticket-table th:nth-child(7), .ticket-table td:nth-child(7) {
            white-space: nowrap; width: 1%; 
        }
        .ticket-table th:nth-child(4), .ticket-table td:nth-child(4) { width: auto; line-height: 1.5; }
        
        .group-header { background-color: #edf2f7; font-weight: 600; color: #2d3748; }
        
        /* 狀態標籤樣式 */
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; display: inline-block; }
        
        /* 訂車狀態 (教會進度) */
        .status-unquoted { background: #edf2f7; color: #4a5568; border: 1px solid #cbd5e0; } 
        .status-quoted { background: #ebf8ff; color: #2b6cb0; border: 1px solid #bee3f8; } 
        .status-booked { background: #c6f6d5; color: #22543d; border: 1px solid #9ae6b4; } 

        /* 派車狀態 (廠商進度) */
        .status-missing-driver { background: #fffaf0; color: #c05621; border: 1px solid #feebc8; } 
        .status-driver-done { background: #e6fffa; color: #285e61; border: 1px solid #b2f5ea; } 
        
        .btn-view { background-color: var(--highlight-color); color: #fff; text-decoration: none; font-weight: 600; font-size: 13px; padding: 6px 12px; border-radius: 4px; display: inline-block; transition: background 0.2s; border: none; cursor: pointer; }
        .btn-view:hover { background-color: #2c5282; }

        /* 手機版卡片樣式 */
        .ticket-cards { display: flex; flex-direction: column; gap: 12px; }
        @media (min-width: 768px) { .ticket-cards { display: none; } }
        .card-group-title { font-weight: 600; color: #2d3748; margin: 15px 0 5px 0; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; font-size: 15px; }
        .card { background: #fff; padding: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 4px solid var(--primary-color); border: 1px solid var(--border-color); border-left-width: 4px; }
        .card.completed { border-left-color: #48bb78; }
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; border-bottom: 1px solid #edf2f7; padding-bottom: 8px; flex-wrap: wrap; gap: 8px;}
        .card-header-status { display: flex; gap: 6px; flex-wrap: wrap; }

        /* 明細編輯視圖 */
        #detailView { display: none; background: #fff; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid var(--border-color); overflow: hidden; }
        .detail-toolbar { background: #edf2f7; padding: 12px 15px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; }
        .btn-back { background: #fff; border: 1px solid #cbd5e0; color: #4a5568; padding: 6px 15px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold; margin-right: 15px; }
        .btn-back:hover { background: #e2e8f0; }
        
        .detail-body { padding: 20px; }
        .info-row { display: flex; margin-bottom: 10px; font-size: 14px; align-items: flex-start; }
        .info-label { width: 80px; color: #718096; font-weight: 600; flex-shrink: 0; }
        .info-value { flex: 1; color: #2d3748; font-weight: bold; }
        
        .itinerary-box { background: #f8fafc; padding: 15px; border-radius: 4px; border: 1px solid #e2e8f0; margin: 15px 0; font-size: 13px; line-height: 1.8; }
        .itinerary-step { display: flex; margin-bottom: 8px; }
        .step-time { color: var(--highlight-color); font-weight: bold; width: 110px; flex-shrink: 0; }
        .step-loc { color: #2d3748; flex: 1; }
        
        .form-section { border-top: 2px dashed #cbd5e0; padding-top: 20px; margin-top: 10px; }
        .form-section h3 { font-size: 15px; color: var(--primary-color); margin: 0 0 15px 0; border-left: 3px solid var(--highlight-color); padding-left: 8px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #4a5568; margin-bottom: 6px; }
        input[type="text"] { width: 100%; padding: 12px; border: 1px solid #ced4da; border-radius: 4px; box-sizing: border-box; font-size: 14px; background: #fff; }
        input[type="text"]:focus { outline: none; border-color: var(--highlight-color); box-shadow: 0 0 0 1px var(--highlight-color); }
        
        button.btn-submit { background: var(--primary-color); color: white; border: none; padding: 14px; width: 100%; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; transition: background 0.2s; margin-top: 10px; }
        button.btn-submit:hover { background: #1a252f; }
        button.btn-submit:disabled { background: #cbd5e0; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="header">
    <h1 id="vendorTitle">系統連線中...</h1>
    <p>請檢視行程明細，並回填派車資訊</p>
</div>

<div id="listView">
    <div class="filter-bar">
        <label>用車日期篩選</label>
        <input type="date" id="dateFilter" onchange="filterTickets()">
        <button class="btn-clear" onclick="document.getElementById('dateFilter').value=''; filterTickets();">[ 清除 ]</button>
    </div>

    <div id="loadingMsg" style="text-align:center; padding:30px; color:#718096; font-size:14px;">資料載入中，請稍候...</div>
    
    <table class="ticket-table" id="desktopTable" style="display: none;">
        <thead>
            <tr>
                <th>用車時間</th>
                <th>行程名稱與單號</th>
                <th>車長與車型需求</th>
                <th>行程摘要 / 說明</th>
                <th>訂車狀態</th>
                <th>派車狀態</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody id="ticketListBody"></tbody>
    </table>

    <div id="ticketCards" class="ticket-cards"></div>
</div>

<div id="detailView">
    <div class="detail-toolbar">
        <button class="btn-back" onclick="closeDetail()">[ 返回列表 ]</button>
        <span style="font-weight:bold; color:#1a2b3c; font-size:15px;" id="detailHeaderTitle">工單明細</span>
    </div>
    <div class="detail-body" id="detailContent">
        </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const token = urlParams.get('token');
let allTickets = [];

document.addEventListener('DOMContentLoaded', fetchTickets);

async function fetchTickets() {
    try {
        const response = await fetch('/admin/public/index.php/api/dispatch_groups/get_by_token?token=' + token);
        const result = await response.json();
        
        if (response.ok && result.status === 'success') {
            document.getElementById('vendorTitle').innerText = `【${result.vendor}】派車調度入口`;
            allTickets = result.data;
            document.getElementById('loadingMsg').style.display = 'none';
            if (window.innerWidth >= 768) {
                document.getElementById('desktopTable').style.display = 'table';
            }
            filterTickets();
        } else {
            document.getElementById('listView').innerHTML = `<div style="text-align:center; color:#e53e3e; font-weight:bold; padding:30px;">${result.error || '無效的安全憑證'}</div>`;
        }
    } catch (e) {
        document.getElementById('listView').innerHTML = `<div style="text-align:center; color:#e53e3e; font-weight:bold; padding:30px;">連線異常，請檢查網路狀態</div>`;
    }
}

function extractRouteSummary(itinerary) {
    if (!itinerary || itinerary.length === 0) return '未提供詳細路線';
    const start = itinerary[0].location || '未知起點';
    const end = itinerary[itinerary.length - 1].location || '未知終點';
    return `${start} → ${end}`;
}

function filterTickets() {
    const selectedDate = document.getElementById('dateFilter').value;
    let filtered = allTickets;
    
    if (selectedDate) {
        filtered = allTickets.filter(t => t.details?.start_date === selectedDate);
    }
    
    renderList(filtered);
}

function renderList(tickets) {
    const tableBody = document.getElementById('ticketListBody');
    const cardContainer = document.getElementById('ticketCards');
    
    tableBody.innerHTML = '';
    cardContainer.innerHTML = '';

    if (tickets.length === 0) {
        const emptyMsg = '查無符合條件之派車單';
        tableBody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:40px; color:#718096;">${emptyMsg}</td></tr>`;
        cardContainer.innerHTML = `<div style="text-align:center; padding:40px; color:#718096; background:#fff; border-radius:4px;">${emptyMsg}</div>`;
        return;
    }

    // 依據「訂車狀態」進行分組 (後端撈取時已按日期排序)
    const groups = {
        'booked': { title: '[ 已訂車 ] - 懇請安排司機與車輛', items: [] },
        'unquoted': { title: '[ 未報價 ] - 等待您的報價回覆', items: [] },
        'quoted': { title: '[ 已收到報價 ] - 教會簽核處理中', items: [] }
    };

    tickets.forEach(t => {
        if (t.status === 'confirmed' || t.status === 'closed') {
            groups['booked'].items.push(t);
        } else if (t.status === 'approving' || t.status === 'approved') {
            groups['quoted'].items.push(t);
        } else {
            groups['unquoted'].items.push(t);
        }
    });

    Object.keys(groups).forEach(key => {
        const group = groups[key];
        if (group.items.length === 0) return;

        // 桌機版分組標題
        tableBody.innerHTML += `
            <tr class="group-header">
                <td colspan="7">${group.title} <span style="color:#718096; font-size:13px; font-weight:normal;">(共 ${group.items.length} 筆)</span></td>
            </tr>
        `;
        
        // 手機版分組標題
        cardContainer.innerHTML += `<div class="card-group-title">${group.title}</div>`;

        group.items.forEach(t => {
            const d = t.details || {};
            
            // --- 判斷：訂車狀態 (看教會系統狀態) ---
            let bookingStatusText = '未報價';
            let bookingStatusClass = 'status-unquoted';
            if (t.status === 'approving' || t.status === 'approved') {
                bookingStatusText = '已收到報價';
                bookingStatusClass = 'status-quoted';
            } else if (t.status === 'confirmed' || t.status === 'closed') {
                bookingStatusText = '已訂車';
                bookingStatusClass = 'status-booked';
            }

            // --- 判斷：派車狀態 (看廠商是否填寫) ---
            const isCompleted = (d.driver_name && d.driver_name.trim() !== '') || (d.license_plate && d.license_plate.trim() !== '');
            const dispatchStatusClass = isCompleted ? 'status-driver-done' : 'status-missing-driver';
            const dispatchStatusText = isCompleted ? '已回報司機車號' : '未回報司機車號';
            const cardClass = isCompleted ? 'card completed' : 'card';
            
            const summary = extractRouteSummary(d.itinerary);
            const dateStr = d.start_date || '未設定';
            const projectName = d.project_name || '<span style="color:#a0aec0; font-size:13px;">(一般工單)</span>';
            const cleanProjectName = d.project_name || '一般工單';
            
            const captainDisplay = d.bus_captain ? `<strong style="color:#2b6cb0;">${d.bus_captain}</strong>` : '<span style="color:#a0aec0; font-size:12px;">尚未指派</span>';
            
            // 處理車款與台數的顯示
            const busCount = d.bus_count || 1;
            const paxDisplay = d.pax ? `${d.pax} <strong style="color:#c05621;">(共 ${busCount} 台)</strong>` : '未填寫';

            // 桌機版資料列
            tableBody.innerHTML += `
                <tr>
                    <td style="font-size:14px; font-weight:600; color:#2b6cb0;">${dateStr}</td>
                    <td><strong style="color:#1a2b3c; font-size:14px;">${projectName}</strong><br><span style="font-size:12px; color:#718096; font-family:monospace;">${t.ticket_no}</span></td>
                    <td>${captainDisplay}<br><span style="font-size:12px; color:#4a5568;">車型：${paxDisplay}</span></td>
                    <td style="color:#4a5568;">${summary}</td>
                    <td><span class="status-badge ${bookingStatusClass}">${bookingStatusText}</span></td>
                    <td><span class="status-badge ${dispatchStatusClass}">${dispatchStatusText}</span></td>
                    <td><button onclick="openDetail('${t.ticket_no}')" class="btn-view">檢視與回填</button></td>
                </tr>
            `;

            // 手機版卡片
            cardContainer.innerHTML += `
                <div class="${cardClass}">
                    <div class="card-header">
                        <span style="font-weight:bold; color:#1a2b3c; font-size:15px;">${cleanProjectName} <br><span style="font-size:12px; color:#718096; font-weight:normal; font-family:monospace;">${t.ticket_no}</span></span>
                        <div class="card-header-status">
                            <span class="status-badge ${bookingStatusClass}">${bookingStatusText}</span>
                            <span class="status-badge ${dispatchStatusClass}">${dispatchStatusText}</span>
                        </div>
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:65px; color:#718096;">用車日期</span> 
                        <strong style="color:#2b6cb0;">${dateStr}</strong>
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:65px; color:#718096;">車長/需求</span> 
                        ${captainDisplay} <br><span style="display:inline-block; width:65px;"></span>(${paxDisplay})
                    </div>
                    <div style="font-size: 13px; color: #4a5568; margin-top: 10px; background: #f8fafc; padding: 10px; border-radius: 4px; border: 1px solid #edf2f7;">
                        ${summary}
                    </div>
                    <div style="margin-top: 15px; text-align: right; border-top: 1px dashed #e2e8f0; padding-top: 10px;">
                        <button onclick="openDetail('${t.ticket_no}')" class="btn-view">檢視與回填</button>
                    </div>
                </div>
            `;
        });
    });
}

function openDetail(ticketNo) {
    const t = allTickets.find(x => x.ticket_no === ticketNo);
    if (!t) return;
    const d = t.details || {};
    
    document.getElementById('detailHeaderTitle').innerText = `${d.project_name || '一般行程'} - 派車明細`;
    
    const dateStr = d.start_date + (d.start_date !== d.end_date && d.end_date ? ' 至 ' + d.end_date : '');
    
    let routeHtml = '';
    if (d.itinerary && d.itinerary.length > 0) {
        routeHtml = d.itinerary.map(i => {
            const dStr = i.date ? i.date.substring(5) + ' ' : '';
            return `
                <div class="itinerary-step">
                    <div class="step-time">[ ${dStr}${i.time} ]</div>
                    <div class="step-loc">${i.location} ${i.action ? `<span style="color:#718096;">(${i.action})</span>` : ''}</div>
                </div>
            `;
        }).join('');
    } else {
        routeHtml = '<div style="color:#718096;">未提供詳細路線</div>';
    }

    const busCount = d.bus_count || 1;
    const paxDisplay = d.pax ? `${d.pax} (共 ${busCount} 台)` : '未填寫';

    const content = `
        <div class="info-row"><div class="info-label">單號</div><div class="info-value" style="font-family:monospace; color:#4a5568;">${t.ticket_no}</div></div>
        <div class="info-row"><div class="info-label">用車日期</div><div class="info-value" style="color:#2b6cb0;">${dateStr}</div></div>
        <div class="info-row"><div class="info-label">車長聯絡</div><div class="info-value">${d.bus_captain || '尚未指派聯絡人'}</div></div>
        <div class="info-row"><div class="info-label">車型數量</div><div class="info-value">${paxDisplay}</div></div>
        <div class="info-row"><div class="info-label">備註事項</div><div class="info-value" style="color:#e53e3e;">${d.remarks || '無'}</div></div>
        
        <div class="itinerary-box">${routeHtml}</div>
        
        <div class="form-section">
            <h3>回填司機與車牌資訊</h3>
            <div class="form-group">
                <label>司機姓名</label>
                <input type="text" id="editDriverName" value="${d.driver_name || ''}" placeholder="輸入司機全名">
            </div>
            <div class="form-group">
                <label>聯絡電話</label>
                <input type="text" id="editDriverPhone" value="${d.driver_phone || ''}" placeholder="輸入手機號碼">
            </div>
            <div class="form-group">
                <label>車牌號碼</label>
                <input type="text" id="editLicensePlate" value="${d.license_plate || ''}" placeholder="輸入車牌號碼">
            </div>
            <button class="btn-submit" id="btnSave" onclick="saveDriver('${t.ticket_no}')">[ 儲存派車資訊 ]</button>
        </div>
    `;
    
    document.getElementById('detailContent').innerHTML = content;
    document.getElementById('listView').style.display = 'none';
    document.getElementById('detailView').style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function closeDetail() {
    document.getElementById('detailView').style.display = 'none';
    document.getElementById('listView').style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function saveDriver(ticketNo) {
    const btn = document.getElementById('btnSave');
    btn.disabled = true;
    btn.innerText = '資料儲存中...';

    const payload = {
        token: token,
        ticket_no: ticketNo,
        driver_name: document.getElementById('editDriverName').value,
        driver_phone: document.getElementById('editDriverPhone').value,
        license_plate: document.getElementById('editLicensePlate').value
    };

    try {
        const response = await fetch('/admin/public/index.php/api/dispatch_groups/update_driver', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        
        if (response.ok) {
            btn.style.background = '#48bb78';
            btn.innerText = '儲存成功！';
            
            const tIndex = allTickets.findIndex(x => x.ticket_no === ticketNo);
            if (tIndex !== -1) {
                allTickets[tIndex].details.driver_name = payload.driver_name;
                allTickets[tIndex].details.driver_phone = payload.driver_phone;
                allTickets[tIndex].details.license_plate = payload.license_plate;
            }
            
            setTimeout(() => {
                closeDetail();
                filterTickets(); 
            }, 1000);
            
        } else {
            alert('儲存失敗，請重試');
            btn.disabled = false;
            btn.innerText = '[ 儲存派車資訊 ]';
        }
    } catch(e) {
        alert('連線異常，請檢查網路');
        btn.disabled = false;
        btn.innerText = '[ 儲存派車資訊 ]';
    }
}
</script>

</body>
</html>