<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>遊覽車工單管理 - 教會行政管理系統</title>
    <style>
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: #f4f6f8; margin: 0; padding: 15px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; flex-wrap: wrap; gap: 15px; }
        h1 { font-size: 20px; color: #2c3e50; margin: 0; }
        
        .filter-bar { background: #fff; padding: 15px; border-radius: 4px; margin-bottom: 15px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; }
        .filter-bar input[type="text"] { flex-grow: 1; min-width: 200px; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; color: #495057; }
        .filter-bar select, .filter-bar input[type="date"] { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; color: #495057; background-color: #fff; }
        .filter-label { font-size: 14px; font-weight: 600; color: #4a5568; margin-right: -5px; margin-left: 5px; }

        .ticket-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 4px; overflow: hidden; display: none; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; }
        /* === 手機版深度優化 === */
        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: stretch; border-bottom: none; gap: 15px; }
            .header-actions { flex-direction: column; width: 100%; gap: 10px; }
            .header-actions .btn-primary, .header-actions .btn-outline-secondary { width: 100%; text-align: center; box-sizing: border-box; padding: 12px; margin: 0; }
            
            .filter-bar { flex-direction: column; align-items: stretch; gap: 10px; }
            .filter-bar input[type="text"], .filter-bar select, .filter-bar input[type="date"] { width: 100%; box-sizing: border-box; padding: 12px; font-size: 16px; /* 防止 iOS 點擊輸入框自動放大 */ }
            .filter-label { margin-left: 0; margin-bottom: -5px; }
            
            .action-bar { flex-direction: column; gap: 10px; padding: 15px; }
            .btn-generate { width: 100%; margin-left: 0; box-sizing: border-box; padding: 12px; }
            #selectedCount { display: block; margin-bottom: 5px; }
            
            .card .card-header { flex-direction: column; align-items: flex-start; gap: 10px; }
            .card .card-header .status-badge { align-self: flex-start; }
            .card .btn-danger, .card .btn-view { display: block; width: 100%; text-align: center; padding: 12px; box-sizing: border-box; margin: 0 0 8px 0; }
        }
        .ticket-table th, .ticket-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 14px; vertical-align: middle; }
        .ticket-table th { background-color: #f8fafc; color: #4a5568; font-weight: 600; }
        
        .ticket-table th:nth-child(1), .ticket-table td:nth-child(1),
        .ticket-table th:nth-child(2), .ticket-table td:nth-child(2),
        .ticket-table th:nth-child(3), .ticket-table td:nth-child(3),
        .ticket-table th:nth-child(4), .ticket-table td:nth-child(4),
        .ticket-table th:nth-child(6), .ticket-table td:nth-child(6),
        .ticket-table th:nth-child(7), .ticket-table td:nth-child(7) {
            white-space: nowrap; width: 1%; 
        }
        .ticket-table th:nth-child(5), .ticket-table td:nth-child(5) {
            width: auto; line-height: 1.5;
        }
        .ticket-table th:nth-child(8), .ticket-table td:nth-child(8) {
            white-space: nowrap; width: 140px; 
        }

        .group-header { background-color: #edf2f7; font-weight: 600; color: #2d3748; }

        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; display: inline-block; }
        .status-pending { background: #feebc8; color: #c05621; }   
        .status-approving { background: #e1effe; color: #1e429f; } 
        .status-approved { background: #c3ddfd; color: #1e3a8a; } 
        .status-confirmed { background: #def7ec; color: #03543f; } 
        .status-closed { background: #f3f4f6; color: #4b5563; }    
        
        .vendor-name { font-weight: 600; color: #2d3748; }
        .vendor-none { font-size: 13px; color: #a0aec0; }

        .ticket-cards { display: flex; flex-direction: column; gap: 12px; margin-top: 15px; margin-bottom: 70px; }
        @media (min-width: 768px) { .ticket-cards { display: none; } }
        .card { background: #fff; padding: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 4px solid #2c3e50; border: 1px solid #e2e8f0; border-left-width: 4px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #edf2f7; padding-bottom: 8px; }

        .btn-primary { padding: 8px 16px; background: #2c3e50; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        .btn-primary:hover { background: #1a202c; }
        
        .btn-view { background-color: #2b6cb0; color: #fff; text-decoration: none; font-weight: 600; font-size: 13px; padding: 6px 12px; border-radius: 4px; display: inline-block; transition: background 0.2s; border: none; }
        .btn-view:hover { background-color: #2c5282; }
        
        .btn-danger { background-color: #e53e3e; color: #fff; text-decoration: none; font-weight: 600; font-size: 13px; padding: 6px 12px; border-radius: 4px; display: inline-block; transition: background 0.2s; border: none; cursor: pointer; margin-left: 5px; }
        .btn-danger:hover { background-color: #c53030; }

        .action-bar { display: none; position: fixed; bottom: 0; left: 0; right: 0; background: #1a2b3c; color: white; padding: 15px; text-align: center; box-shadow: 0 -2px 10px rgba(0,0,0,0.15); z-index: 1000; border-top: 1px solid #2d3748; }
        .btn-generate { background: #2b6cb0; color: white; border: 1px solid #4299e1; padding: 10px 20px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 14px; margin-left: 20px; transition: background 0.2s;}
        .btn-generate:hover { background: #3182ce; }
        .ticket-cb { transform: scale(1.2); cursor: pointer; }
        
        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-secondary { background-color: #4a5568; }
        .btn-secondary:hover { background-color: #2d3748; }
        .btn-success { background-color: #38a169; }
        .btn-success:hover { background-color: #276749; }
        .btn-vip { background-color: #ed8936; border: none; }
        .btn-vip:hover { background-color: #dd6b20; }

        .btn-outline { background: transparent; color: #2c3e50; border: 1px solid #2c3e50; padding: 8px 16px; border-radius: 4px; font-weight: 600; font-size: 14px; text-decoration: none; display: inline-block; transition: background 0.2s; }
        .btn-outline:hover { background: #e2e8f0; }
    </style>
</head>
<body>

<div class="header">
    <h1>遊覽車工單管理</h1>
    <div class="header-actions" style="align-items: center;">
        <a href="/admin/public/index.php/dashboard" class="btn-outline">[ 回總部 ]</a>
        <button onclick="exportFinance()" class="btn-primary btn-success">[ 匯出財務報表 ]</button>
        <a href="/admin/public/index.php/admin/requesters" class="btn-primary btn-vip">[ 管理 VIP 訂車人 ]</a>
        <a href="/admin/public/index.php/admin/ticket_groups" class="btn-primary btn-secondary">[ 工單群組管理 ]</a>
        <a href="/admin/public/index.php/admin/dispatch" class="btn-primary">[ + 新建工單 ]</a>
    </div>
</div>

<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="搜尋行程名稱或申請人..." onkeyup="filterTickets()">
    
    <span class="filter-label">用車日期</span>
    <input type="date" id="dateFilter" onchange="filterTickets()" title="篩選用車日期">
    
    <span class="filter-label">排序</span>
    <select id="sortFilter" onchange="filterTickets()">
        <option value="date_asc">用車時間 (近到遠)</option>
        <option value="date_desc">用車時間 (遠到近)</option>
        <option value="created_desc">建單時間 (新到舊)</option>
    </select>

    <select id="statusFilter" onchange="filterTickets()">
        <option value="">所有狀態</option>
        <option value="pending">處理中</option>
        <option value="approving">待簽核</option>
        <option value="approved">已審核</option>
        <option value="confirmed">已訂車</option>
        <option value="closed">結案</option>
    </select>
</div>

<div id="loadingMsg" style="text-align: center; padding: 30px; color: #718096; font-size: 14px;">系統連線中，請稍候...</div>

<table class="ticket-table" id="desktopTable" style="display: none;">
    <thead>
        <tr>
            <th style="width: 30px; text-align: center;">勾選</th>
            <th>用車時間</th>
            <th>類別與申請人</th>
            <th>行程名稱</th>
            <th>行程摘要 / 說明</th>
            <th>廠商名稱</th>
            <th>當前狀態</th>
            <th>管理操作</th>
        </tr>
    </thead>
    <tbody id="ticketListBody"></tbody>
</table>

<div id="ticketCards" class="ticket-cards"></div>

<div id="actionBar" class="action-bar">
    <span id="selectedCount" style="font-weight:bold; font-size:15px; margin-right:20px;">已選擇 0 筆行程</span>
    <button class="btn-generate" onclick="createNewGroup()">[ 建立新群組並產生連結 ]</button>
    <button class="btn-generate" style="background:#4a5568; border-color:#2d3748;" onclick="addToExistingGroup()">[ 加入現有群組 ]</button>
</div>

<script>
let allTickets = [];

const statusMap = {
    'pending': { text: '處理中', class: 'status-pending' },
    'approving': { text: '待簽核', class: 'status-approving' },
    'approved': { text: '已審核', class: 'status-approved' },
    'confirmed': { text: '已訂車', class: 'status-confirmed' },
    'closed': { text: '結案', class: 'status-closed' }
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
            filterTickets();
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
        return `${start} → ${end}`;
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
        tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:40px; color:#718096;">查無符合條件之工單資料</td></tr>';
        cardContainer.innerHTML = '<div style="text-align:center; padding:40px; color:#718096; background:#fff; border-radius:4px;">查無符合條件之工單資料</div>';
        return;
    }

    const groups = {
        'pending': { title: '[ 處理中 ] - 尋找廠商或報價中', items: [] },
        'approving': { title: '[ 待簽核 ] - 等待申請人確認', items: [] },
        'approved': { title: '[ 已審核 ] - 申請人已同意報價，待正式派工', items: [] },
        'confirmed': { title: '[ 已訂車 ] - 已向廠商確認派車', items: [] },
        'closed': { title: '[ 結案單據 ] - 用車完成或歸檔', items: [] }
    };

    tickets.forEach(t => {
        let currentStatus = t.status === 'draft' ? 'pending' : t.status;
        if (groups[currentStatus]) {
            groups[currentStatus].items.push(t);
        } else {
            groups['pending'].items.push(t);
        }
    });

    Object.keys(groups).forEach(key => {
        const group = groups[key];
        if (group.items.length === 0) return;

        tableBody.innerHTML += `
            <tr class="group-header">
                <td colspan="8">${group.title} <span style="color:#718096; font-size:13px; font-weight:normal;">(共 ${group.items.length} 筆)</span></td>
            </tr>
        `;
        
        cardContainer.innerHTML += `<div style="font-weight:600; color:#2d3748; margin: 20px 0 10px 0; border-bottom: 2px solid #e2e8f0; padding-bottom:5px;">${group.title}</div>`;

        group.items.forEach(t => {
            let currentStatus = t.status === 'draft' ? 'pending' : t.status;
            const statusInfo = statusMap[currentStatus] || { text: currentStatus, class: 'status-pending' };
            const typeName = typeMap[t.type] || t.type;
            const summary = extractRouteSummary(t);
            const detailUrl = `/admin/public/index.php/admin/tickets/detail?no=${t.ticket_no}`;
            const usageDate = t.details?.start_date || '<span style="color:#a0aec0;">未設定</span>';
            
            const projectName = t.details?.project_name || '<span style="color:#a0aec0; font-size:13px;">(一般工單)</span>';
            const cleanProjectName = t.details?.project_name || '一般工單'; 
            
            const busCount = t.details?.bus_count || 1;
            const paxInfo = t.details?.pax ? ` - ${t.details.pax} <strong style="color:#c05621;">(共 ${busCount} 台)</strong>` : '';

            let vendorDisplay = '<span class="vendor-none">尚未指派</span>';
            if (t.vendor_name) {
                vendorDisplay = `<span class="vendor-name">${t.vendor_name}</span>`;
            }

            // 桌機版資料列
            tableBody.innerHTML += `
                <tr>
                    <td style="text-align: center;"><input type="checkbox" class="ticket-cb" value="${t.ticket_no}" onchange="updateSelectedCount()"></td>
                    <td style="font-size:14px; font-weight:600; color:#2b6cb0;">${usageDate}</td>
                    <td><strong style="color:#2d3748;">${t.applicant_name}</strong><br><span style="font-size:12px; color:#718096;">${typeName}${paxInfo}</span></td>
                    <td><strong style="color:#1a2b3c; font-size:14px;">${projectName}</strong></td>
                    <td style="color:#4a5568;">${summary}</td>
                    <td>${vendorDisplay}</td>
                    <td><span class="status-badge ${statusInfo.class}">${statusInfo.text}</span></td>
                    <td>
                        <a href="${detailUrl}" class="btn-view">查看詳情</a>
                        <button onclick="deleteTicket('${t.ticket_no}')" class="btn-danger">刪除</button>
                    </td>
                </tr>
            `;

            // 手機版卡片
            cardContainer.innerHTML += `
                <div class="card">
                    <div class="card-header">
                        <div>
                            <input type="checkbox" class="ticket-cb" value="${t.ticket_no}" onchange="updateSelectedCount()" style="transform:scale(1.3); margin-right:8px; vertical-align:middle;">
                            <span style="font-weight:bold; color:#1a2b3c; font-size:15px; vertical-align:middle;">${cleanProjectName}</span>
                        </div>
                        <span class="status-badge ${statusInfo.class}">${statusInfo.text}</span>
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:65px; color:#718096;">用車時間</span> 
                        <strong style="color:#2b6cb0;">${usageDate}</strong>
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:65px; color:#718096;">申請人</span> 
                        <strong style="color:#2d3748;">${t.applicant_name}</strong> (${typeName})
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:65px; color:#718096;">需求車型</span> 
                        <strong style="color:#2d3748;">${t.details?.pax || '未填寫'}</strong> <span style="color:#c05621; font-weight:bold;">(共 ${busCount} 台)</span>
                    </div>
                    <div style="font-size: 14px; margin-bottom: 8px;">
                        <span style="display:inline-block; width:65px; color:#718096;">廠商名稱</span> 
                        ${vendorDisplay}
                    </div>
                    <div style="font-size: 13px; color: #4a5568; margin-top: 10px; background: #f8fafc; padding: 10px; border-radius: 4px; border: 1px solid #edf2f7;">
                        ${summary}
                    </div>
                    <div style="margin-top: 15px; border-top: 1px dashed #e2e8f0; padding-top: 10px; display: flex; justify-content: space-between;">
                        <button onclick="deleteTicket('${t.ticket_no}')" class="btn-danger" style="margin-left: 0;">刪除單據</button>
                        <a href="${detailUrl}" class="btn-view">查看詳情</a>
                    </div>
                </div>
            `;
        });
    });
}

function filterTickets() {
    const keyword = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const date = document.getElementById('dateFilter').value;
    const sortMethod = document.getElementById('sortFilter').value;

    let filtered = allTickets.filter(t => {
        const pName = t.details?.project_name ? t.details.project_name.toLowerCase() : '';
        const matchKeyword = t.ticket_no.toLowerCase().includes(keyword) || 
                             t.applicant_name.toLowerCase().includes(keyword) || 
                             pName.includes(keyword);
        
        let actualStatus = t.status === 'draft' ? 'pending' : t.status;
        const matchStatus = status === '' || actualStatus === status;
        
        const tDate = t.details?.start_date || ''; 
        const matchDate = date === '' || tDate === date;

        return matchKeyword && matchStatus && matchDate;
    });

    filtered.sort((a, b) => {
        if (sortMethod === 'date_asc' || sortMethod === 'date_desc') {
            let dateA = a.details?.start_date || (sortMethod === 'date_asc' ? '9999-12-31' : '0000-00-00');
            let dateB = b.details?.start_date || (sortMethod === 'date_asc' ? '9999-12-31' : '0000-00-00');
            
            if (dateA === dateB) return b.id - a.id; 
            if (sortMethod === 'date_asc') return dateA.localeCompare(dateB);
            return dateB.localeCompare(dateA);
            
        } else if (sortMethod === 'created_desc') {
            let ca = a.created_at || '';
            let cb = b.created_at || '';
            return cb.localeCompare(ca);
        }
        return 0;
    });

    renderTickets(filtered);
    updateSelectedCount();
}

function updateSelectedCount() {
    const checked = document.querySelectorAll('.ticket-cb:checked');
    const bar = document.getElementById('actionBar');
    if(checked.length > 0) {
        bar.style.display = 'block';
        document.getElementById('selectedCount').innerText = `已選擇 ${checked.length} 筆行程`;
    } else {
        bar.style.display = 'none';
    }
}

function exportFinance() {
    const today = new Date();
    const defaultMonth = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0');
    const month = prompt('請輸入欲匯出之「用車月份」 (格式 YYYY-MM)：\n(若欲匯出所有歷史結案單，請清空輸入框並按確定)', defaultMonth);
    if (month === null) return;
    
    let url = '/admin/public/index.php/api/tickets/export_finance';
    if (month.trim() !== '') { url += '?month=' + encodeURIComponent(month.trim()); }
    window.location.href = url;
}

async function createNewGroup() {
    const checked = document.querySelectorAll('.ticket-cb:checked');
    const ticketNos = Array.from(checked).map(cb => cb.value);
    if (ticketNos.length === 0) return;
    
    const groupName = prompt('請輸入群組名稱 (例如：26/6/10專案名稱)：');
    if (!groupName) return;
    const vendorName = prompt('請輸入發送對象的「廠商名稱」：');
    if (!vendorName) return;

    try {
        const response = await fetch('/admin/public/index.php/api/dispatch_groups/create', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ group_name: groupName, vendor_name: vendorName, ticket_nos: ticketNos })
        });
        const result = await response.json();
        
        if (response.ok && result.status === 'success') {
            const copyText = `您好，詢價「${groupName}」行程如下：\n${result.url}`;
            
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(copyText);
                    alert('已成功建立群組，並自動複製詢價文案，您可直接貼上並發送給廠商。');
                } catch (err) {
                    prompt('群組已建立完成。請手動複製以下訊息並發送給廠商：', copyText);
                }
            } else {
                prompt('群組已建立完成。(因非安全連線無法自動複製)\n請手動複製以下訊息並發送給廠商：', copyText);
            }
            
            document.querySelectorAll('.ticket-cb').forEach(cb => cb.checked = false);
            updateSelectedCount();
        } else { alert('建立失敗：' + result.error); }
    } catch(e) { alert('連線異常，請檢查網路狀態。'); }
}

async function addToExistingGroup() {
    const checked = document.querySelectorAll('.ticket-cb:checked');
    const ticketNos = Array.from(checked).map(cb => cb.value);
    if (ticketNos.length === 0) return;

    try {
        const res = await fetch('/admin/public/index.php/api/dispatch_groups/list');
        const result = await res.json();
        if (!res.ok || result.data.length === 0) { alert('目前無任何群組，請先建立新群組。'); return; }

        let promptText = "請輸入欲加入之群組編號 (ID)：\n\n";
        result.data.slice(0, 10).forEach(g => {
            promptText += `[ ID: ${g.id} ] ${g.group_name} (${g.vendor_name})\n`;
        });
        
        const groupId = prompt(promptText);
        if (!groupId || isNaN(groupId)) return;

        const addRes = await fetch('/admin/public/index.php/api/dispatch_groups/add_tickets', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ group_id: parseInt(groupId), ticket_nos: ticketNos })
        });
        
        if (addRes.ok) {
            alert('已成功將工單加入指定群組。');
            document.querySelectorAll('.ticket-cb').forEach(cb => cb.checked = false);
            updateSelectedCount();
        } else { alert('加入失敗，請重試。'); }
    } catch(e) { alert('連線異常，請檢查網路狀態。'); }
}

async function deleteTicket(ticketNo) {
    if (!confirm(`【系統警告】確定要永久刪除工單 ${ticketNo} 嗎？\n\n刪除後將無法復原，且該工單關聯之「廠商報價紀錄」與「簽核紀錄」皆會被一併清除。`)) {
        return;
    }

    try {
        const response = await fetch('/admin/public/index.php/api/tickets/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ticket_no: ticketNo })
        });
        const result = await response.json();
        
        if (response.ok && result.status === 'success') {
            alert('工單已成功刪除。');
            fetchTickets();
        } else {
            alert('刪除失敗：' + (result.error || '未知錯誤'));
        }
    } catch(e) {
        alert('連線異常，請檢查網路狀態。');
    }
}

async function generateRequesterLink() {
    const applicantName = prompt('請輸入要建立專屬入口的「VIP申請人/單位名稱」：\n(系統將鎖定此名稱撈取對應紀錄)');
    if (!applicantName || applicantName.trim() === '') return;

    try {
        const response = await fetch('/admin/public/index.php/api/requester/generate_link', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ applicant_name: applicantName.trim() })
        });
        const result = await response.json();
        
        if (response.ok && result.status === 'success') {
            const copyText = `您好，這是您的專屬派車服務大廳網址：\n${result.url}\n\n您隨時可在此查詢派車進度，或快速送出新需求。`;
            
            if (navigator.clipboard && window.isSecureContext) {
                // 【修復關鍵】：加上 try-catch，如果瀏覽器阻擋自動複製，就安全降級為手動複製
                try {
                    await navigator.clipboard.writeText(copyText);
                    alert(`網址已產生並複製完成！\n您可直接貼上並發送給【${applicantName}】。`);
                } catch (clipboardErr) {
                    prompt(`網址已產生完成。請手動複製並發送給【${applicantName}】：`, copyText);
                }
            } else {
                prompt(`網址已產生完成。請手動複製並發送給【${applicantName}】：`, copyText);
            }
            
        } else { 
            alert('產生失敗：' + result.error); 
        }
    } catch(e) { 
        alert('系統發生異常：' + e.message); 
    }
}
</script>

</body>
</html>