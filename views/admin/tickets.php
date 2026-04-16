<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>歷史工單管理 - 教會行政管理系統</title>
    <style>
        /* 嚴謹的企業級商務配色與字體 */
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: #f4f6f8; margin: 0; padding: 15px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
        h1 { font-size: 20px; color: #2c3e50; margin: 0; }
        
        /* 篩選列 */
        .filter-bar { background: #fff; padding: 15px; border-radius: 4px; margin-bottom: 15px; display: flex; gap: 10px; flex-wrap: wrap; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; }
        .filter-bar input, .filter-bar select { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; color: #495057; }
        .filter-bar input { flex-grow: 1; min-width: 200px; }

        /* 桌機版資料表 */
        .ticket-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 4px; overflow: hidden; display: none; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; }
        @media (min-width: 768px) { .ticket-table { display: table; } }
        .ticket-table th, .ticket-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 14px; }
        .ticket-table th { background-color: #f8fafc; color: #4a5568; font-weight: 600; }
        
        /* 群組標題列 */
        .group-header { background-color: #edf2f7; font-weight: 600; color: #2d3748; }

        /* 手機版卡片 */
        .ticket-cards { display: flex; flex-direction: column; gap: 12px; }
        @media (min-width: 768px) { .ticket-cards { display: none; } }
        .card { background: #fff; padding: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 4px solid #2c3e50; border: 1px solid #e2e8f0; border-left-width: 4px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #edf2f7; padding-bottom: 8px; }
        
        /* 標籤與狀態 */
        .ticket-no { font-weight: 600; color: #2b6cb0; font-family: monospace; font-size: 15px; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .status-draft { background: #edf2f7; color: #4a5568; }
        .status-pending { background: #feebc8; color: #c05621; }
        .status-confirmed { background: #c6f6d5; color: #22543d; }
        
        .vendor-info { font-size: 13px; font-weight: 600; color: #4a5568; background: #f8fafc; padding: 4px 8px; border-radius: 4px; border: 1px dashed #cbd5e0; display: inline-block; }

        /* 操作按鈕 */
        .btn-primary { padding: 8px 16px; background: #2c3e50; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; }
        .btn-primary:hover { background: #1a202c; }
        
        .btn-view { color: #2b6cb0; text-decoration: none; font-weight: 600; font-size: 13px; padding: 4px 8px; border: 1px solid transparent; border-radius: 4px; }
        .btn-view:hover { background: #ebf8ff; border-color: #bee3f8; }
        
        .btn-upload { color: #c05621; text-decoration: none; font-weight: 600; font-size: 13px; padding: 4px 8px; border: 1px solid #fbd38d; border-radius: 4px; background: #fffaf0; margin-left: 5px; }
        .btn-upload:hover { background: #feebc8; }
    </style>
</head>
<body>

<div class="header">
    <h1>歷史工單管理</h1>
    <a href="/admin/public/index.php/admin/dispatch" class="btn-primary">+ 新建工單</a>
</div>

<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="搜尋單號或申請人..." onkeyup="filterTickets()">
    
    <select id="typeFilter" onchange="filterTickets()">
        <option value="">所有類別</option>
        <option value="bus">遊覽車</option>
        <option value="repair">修繕</option>
        <option value="procurement">採購</option>
    </select>

    <select id="statusFilter" onchange="filterTickets()">
        <option value="">所有狀態</option>
        <option value="draft">草稿</option>
        <option value="pending">詢價/處理中</option>
        <option value="confirmed">已確認/結案</option>
    </select>
</div>

<div id="loadingMsg" style="text-align: center; padding: 30px; color: #718096; font-size: 14px;">系統連線中，請稍候...</div>

<table class="ticket-table" id="desktopTable" style="display: none;">
    <thead>
        <tr>
            <th>單號</th>
            <th>建單時間</th>
            <th>類別與申請人</th>
            <th>行程摘要 / 說明</th>
            <th>廠商 / 報價狀態</th>
            <th>當前狀態</th>
            <th>管理操作</th>
        </tr>
    </thead>
    <tbody id="ticketListBody"></tbody>
</table>

<div id="ticketCards" class="ticket-cards"></div>

<script>
let allTickets = [];

const statusMap = {
    'draft': { text: '草稿', class: 'status-draft' },
    'pending': { text: '詢價/處理中', class: 'status-pending' },
    'confirmed': { text: '已確認/結案', class: 'status-confirmed' }
};

const typeMap = {
    'bus': '遊覽車',
    'repair': '修繕',
    'procurement': '採購'
};

document.addEventListener('DOMContentLoaded', fetchTickets);

async function fetchTickets() {
    try {
        const response = await fetch('/admin/public/index.php/api/tickets/list');
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            allTickets = result.data;
            document.getElementById('loadingMsg').style.display = 'none';
            if (window.innerWidth >= 768) {
                document.getElementById('desktopTable').style.display = 'table';
            }
            renderTickets(allTickets);
        } else {
            document.getElementById('loadingMsg').innerText = '資料載入失敗：' + (result.error || '未知錯誤');
        }
    } catch (error) {
        document.getElementById('loadingMsg').innerText = '連線異常，請檢查您的網路狀態。';
    }
}

function extractRouteSummary(ticket) {
    if (ticket.type !== 'bus') {
        return ticket.details?.description || '無詳細說明';
    }

    if (ticket.details?.itinerary && ticket.details.itinerary.length > 0) {
        const route = ticket.details.itinerary;
        const start = route[0].location || '未知起點';
        const end = route[route.length - 1].location || '未知終點';
        const date = ticket.details.start_date ? `[${ticket.details.start_date}] ` : '';
        return `${date}${start} → ${end}`;
    }
    
    const start = ticket.details?.pickup_location || '未知起點';
    const end = ticket.details?.destination || '未知終點';
    return `${start} → ${end}`;
}

function renderTickets(tickets) {
    const tableBody = document.getElementById('ticketListBody');
    const cardContainer = document.getElementById('ticketCards');
    
    tableBody.innerHTML = '';
    cardContainer.innerHTML = '';

    if(tickets.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:30px; color:#718096;">查無符合條件之工單資料</td></tr>';
        cardContainer.innerHTML = '<div style="text-align:center; padding:30px; color:#718096; background:#fff; border-radius:4px;">查無符合條件之工單資料</div>';
        return;
    }

    // 依據狀態進行分組 (移除所有表情符號)
    const groups = {
        'pending': { title: '[ 處理中單據 ] - 需進行報價或簽核', items: [] },
        'confirmed': { title: '[ 已結案單據 ] - 派工完成或已歸檔', items: [] },
        'draft': { title: '[ 草稿單據 ] - 尚未發包', items: [] }
    };

    tickets.forEach(t => {
        const groupKey = groups[t.status] ? t.status : 'draft';
        groups[groupKey].items.push(t);
    });

    Object.keys(groups).forEach(key => {
        const group = groups[key];
        if (group.items.length === 0) return;

        // 桌機版群組標題
        tableBody.innerHTML += `
            <tr class="group-header">
                <td colspan="7">${group.title} <span style="color:#718096; font-size:13px; font-weight:normal;">(共 ${group.items.length} 筆)</span></td>
            </tr>
        `;
        
        // 手機版群組標題
        cardContainer.innerHTML += `<div style="font-weight:600; color:#2d3748; margin: 20px 0 10px 0; border-bottom: 2px solid #e2e8f0; padding-bottom:5px;">${group.title}</div>`;

        group.items.forEach(t => {
            const statusInfo = statusMap[t.status] || { text: t.status, class: 'status-draft' };
            const typeName = typeMap[t.type] || t.type;
            const summary = extractRouteSummary(t);
            const detailUrl = `/admin/public/index.php/admin/tickets/detail?no=${t.ticket_no}`;
            
            // 處理廠商顯示邏輯 (配合規格書 quotes/vendors)
            let vendorDisplay = '<span style="color:#a0aec0;">尚未指派</span>';
            let actionButtons = `<a href="${detailUrl}" class="btn-view">查看詳情</a>`;

            if (t.status === 'pending') {
                vendorDisplay = '<span class="vendor-info">等待報價上傳...</span>';
                actionButtons += `<a href="${detailUrl}&action=upload_quote" class="btn-upload">上傳報價單</a>`;
            } else if (t.status === 'confirmed') {
                // 未來可從資料庫撈取真實廠商名稱 (t.vendor_name)
                vendorDisplay = `<span class="vendor-info" style="border-color:#68d391; background:#f0fff4; color:#276749;">${t.vendor_name || '已指定廠商'}</span>`;
            }

            // 桌機版資料列
            tableBody.innerHTML += `
                <tr>
                    <td class="ticket-no">${t.ticket_no}</td>
                    <td style="font-size:13px; color:#718096;">${t.created_at || '無紀錄'}</td>
                    <td><strong style="color:#2d3748;">${t.applicant_name}</strong><br><span style="font-size:12px; color:#718096;">${typeName}</span></td>
                    <td>${summary}</td>
                    <td>${vendorDisplay}</td>
                    <td><span class="status-badge ${statusInfo.class}">${statusInfo.text}</span></td>
                    <td>${actionButtons}</td>
                </tr>
            `;

            // 手機版卡片
            cardContainer.innerHTML += `
                <div class="card">
                    <div class="card-header">
                        <span class="ticket-no">${t.ticket_no}</span>
                        <span class="status-badge ${statusInfo.class}">${statusInfo.text}</span>
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:60px; color:#718096;">申請人</span> 
                        <strong style="color:#2d3748;">${t.applicant_name}</strong> (${typeName})
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:60px; color:#718096;">廠商</span> 
                        ${vendorDisplay}
                    </div>
                    <div style="font-size: 13px; color: #4a5568; margin-top: 10px; background: #f8fafc; padding: 10px; border-radius: 4px; border: 1px solid #edf2f7;">
                        ${summary}
                    </div>
                    <div style="margin-top: 15px; text-align: right; border-top: 1px dashed #e2e8f0; padding-top: 10px;">
                        ${actionButtons}
                    </div>
                </div>
            `;
        });
    });
}

function filterTickets() {
    const keyword = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const type = document.getElementById('typeFilter').value;

    const filtered = allTickets.filter(t => {
        const matchKeyword = t.ticket_no.toLowerCase().includes(keyword) || t.applicant_name.toLowerCase().includes(keyword);
        const matchStatus = status === '' || t.status === status;
        const matchType = type === '' || t.type === type;
        return matchKeyword && matchStatus && matchType;
    });

    renderTickets(filtered);
}
</script>

</body>
</html>