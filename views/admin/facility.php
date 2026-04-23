<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$userRole = $_SESSION['user_role'] ?? 'staff';
$userName = $_SESSION['user_name'] ?? '同工';
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>復興大樓修繕管理系統</title>
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <style>
        :root { --primary-navy: #2c3e50; --secondary-grey: #4a5568; --light-bg: #f4f6f8; --border-color: #e2e8f0; --success-green: #38a169; --warning-orange: #dd6b20; }
        body { font-family: "Segoe UI", sans-serif; background-color: var(--light-bg); margin: 0; padding: 15px; color: #333; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid var(--primary-navy); padding-bottom: 10px; flex-wrap: wrap; gap: 10px; }
        h1 { font-size: 20px; color: var(--primary-navy); margin: 0; }
        
        .admin-only { display: <?= $userRole === 'admin' ? 'inline-block' : 'none !important' ?>; }

        .tabs { display: flex; gap: 5px; margin-bottom: -1px; overflow-x: auto; white-space: nowrap; }
        .tab-item { padding: 10px 15px; background: #edf2f7; border: 1px solid var(--border-color); border-bottom: none; border-radius: 5px 5px 0 0; cursor: pointer; font-weight: 600; font-size: 14px; color: var(--secondary-grey); }
        .tab-item.active { background: #fff; color: var(--primary-navy); border-top: 3px solid var(--primary-navy); padding-bottom: 11px; }

        .tab-content { background: #fff; border: 1px solid var(--border-color); border-radius: 0 5px 5px 5px; padding: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); min-height: 400px; }
        .pane { display: none; }
        .pane.active { display: block; }

        .btn { padding: 8px 14px; border-radius: 4px; font-weight: bold; font-size: 13px; cursor: pointer; border: none; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--primary-navy); color: #fff; }
        .btn-processed { background: var(--success-green); color: #fff; }
        .btn-further { background: var(--warning-orange); color: #fff; }
        .btn-outline { background: transparent; border: 1px solid var(--border-color); color: var(--secondary-grey); }
        .btn-danger { background: transparent; color: #e53e3e; border: 1px solid #e53e3e; }

        /* 表格與卡片設計 */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border-color); font-size: 14px; }
        th { background: #f8fafc; color: var(--secondary-grey); }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }

        /* 彈窗樣式 */
        .modal { display:none; position:fixed; z-index:1000; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; padding: 15px; box-sizing: border-box; }
        .modal-content { background:#fff; padding:25px; border-radius:8px; width:100%; max-width:450px; position: relative; }
        .modal-header { font-size: 18px; font-weight:bold; margin-bottom:15px; color: var(--primary-navy); border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 14px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px; }

        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr { display: block; }
            thead tr { display: none; }
            tr { margin-bottom: 15px; border: 1px solid var(--border-color); border-radius: 6px; padding: 5px; }
            td { text-align: right; padding-left: 45%; position: relative; border-bottom: 1px dashed #eee; }
            td::before { content: attr(data-label); position: absolute; left: 10px; font-weight: 600; color: #718096; }
            td:first-child { text-align: left; padding-left: 10px; background: #f8fafc; font-size: 16px; font-weight: bold; }
            td:first-child::before { display: none; }
            .btn-further { margin-top: 8px; }
        }
    </style>
</head>
<body>

<div class="modal" id="repairModal">
    <div class="modal-content">
        <div class="modal-header">發起修繕需求</div>
        <form id="newRepairForm">
            <div class="form-group">
                <label>修繕項目名稱</label>
                <input type="text" id="mProjectName" placeholder="例如：4F 電梯門異音維修" required>
            </div>
            <div class="form-group">
                <label>負責單位/廠商</label>
                <select id="mVendorSelect" onchange="toggleManualInput(this.value)">
                    <option value="內部維修">內部維修</option>
                    <option value="外部廠商">外部廠商</option>
                    <option value="manual">自行輸入名稱...</option>
                </select>
                <input type="text" id="mManualVendor" style="display:none; margin-top:8px;" placeholder="請輸入廠商名稱">
            </div>
            <div class="form-group">
                <label>申請人</label>
                <input type="text" id="mApplicant" value="<?= $userName ?>">
            </div>
            <div class="form-group">
                <label>問題備註</label>
                <textarea id="mRemarks" rows="3"></textarea>
            </div>
            <div style="display:flex; gap:10px;">
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal()">取消</button>
                <button type="submit" class="btn btn-primary" style="flex:1;">確認發起</button>
            </div>
        </form>
    </div>
</div>

<div class="header">
    <h1>復興大樓修繕管理系統</h1>
    <div style="display: flex; gap: 8px; align-items: center;">
        <span style="font-size: 14px; font-weight: bold; color: #2b6cb0;">您好，<?= $userName ?></span>
        <button class="btn btn-outline admin-only" onclick="copyPublicLink()">[ 公開連結 ]</button>
        <button class="btn btn-primary admin-only" onclick="openModal()">[ + 發起報修 ]</button>
        <a href="/admin/public/index.php/logout" class="btn btn-danger">[ 登出 ]</a>
    </div>
</div>

<div class="tabs">
    <div class="tab-item active" onclick="switchTab(event, 'list-view')">修繕進度</div>
    <div class="tab-item" onclick="switchTab(event, 'contract-view')">定期保養</div>
    <div class="tab-item" onclick="switchTab(event, 'calendar-view')">行事曆</div>
</div>

<div class="tab-content">
    <div id="list-view" class="pane active">
        <table>
            <thead>
                <tr>
                    <th>維修項目</th>
                    <th>負責單位/廠商</th>
                    <th>目前狀態</th>
                    <th>申請人</th>
                    <th>日期</th>
                    <th>進度更新</th>
                </tr>
            </thead>
            <tbody id="repairList"></tbody>
        </table>
    </div>

    <div id="contract-view" class="pane">
        <table>
            <thead>
                <tr>
                    <th>任務名稱</th>
                    <th>頻率</th>
                    <th>下次執行日</th>
                    <th>狀態</th>
                    <th class="admin-only">管理</th>
                </tr>
            </thead>
            <tbody id="contractList"></tbody>
        </table>
    </div>

    <div id="calendar-view" class="pane">
        <div id='calendar'></div>
    </div>
</div>

<script>
    const userRole = '<?= $userRole ?>';
    const userName = '<?= $userName ?>';
    let calendar;

    document.addEventListener('DOMContentLoaded', function() {
        fetchData();
        initCalendar();
    });

    async function fetchData() {
        try {
            const response = await fetch('/admin/public/index.php/api/facility/overview');
            const result = await response.json();
            if (result.status === 'success') {
                renderRepairs(result.data.repairs);
                renderContracts(result.data.contracts);
                updateCalendarEvents(result.data);
            }
        } catch (e) { console.error('載入失敗:', e); }
    }

    function renderRepairs(data) {
        const tbody = document.getElementById('repairList');
        tbody.innerHTML = data.map(t => {
            // 狀態顏色映射
            let badgeStyle = "background:#edf2f7; color:#4a5568;"; // 預設 pending
            if(t.status === 'processing') badgeStyle = "background:#ebf8ff; color:#2b6cb0;";
            if(t.status === 'closed') badgeStyle = "background:#f0fff4; color:#38a169;";

            const statusLabel = (t.status === 'processing') ? '處理中' : (t.status === 'closed' ? '已結案' : '待處理');

            return `
            <tr>
                <td data-label="維修項目"><strong>${t.project_name}</strong></td>
                <td data-label="負責單位">${t.vendor_name || '內部處理'}</td>
                <td data-label="狀態"><span class="badge" style="${badgeStyle}">${statusLabel}</span></td>
                <td data-label="申請人">${t.applicant_name}</td>
                <td data-label="日期">${t.created_at.split(' ')[0]}</td>
                <td data-label="進度">
                    ${t.status !== 'closed' ? `
                        <button class="btn btn-processed" onclick="updateStatus('${t.ticket_no}', 'closed')">已處理</button>
                        <button class="btn btn-further" onclick="addWorkLog('${t.ticket_no}')">需進一步處理</button>
                    ` : '<span style="color:#718096;">- 已完成 -</span>'}
                </td>
            </tr>
        `}).join('');
    }

    function renderContracts(data) {
        const tbody = document.getElementById('contractList');
        tbody.innerHTML = data.map(c => `
            <tr>
                <td data-label="任務名稱"><strong>${c.title}</strong></td>
                <td data-label="執行頻率">${c.frequency}</td>
                <td data-label="下次執行" style="color:#e53e3e; font-weight:bold;">${c.next_due_date}</td>
                <td data-label="狀態"><span class="badge" style="background:#f0fff4; color:#38a169;">監控中</span></td>
                ${userRole === 'admin' ? `<td data-label="管理"><button class="btn btn-outline">[ 設定 ]</button></td>` : ''}
            </tr>
        `).join('');
    }

    // 彈窗邏輯
    function openModal() { document.getElementById('repairModal').style.display = 'flex'; }
    function closeModal() { document.getElementById('repairModal').style.display = 'none'; }
    function toggleManualInput(val) {
        document.getElementById('mManualVendor').style.display = (val === 'manual') ? 'block' : 'none';
    }

    // 發起新報修
    document.getElementById('newRepairForm').onsubmit = async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        btn.disabled = true; btn.innerText = '處理中...';

        const vendorSelect = document.getElementById('mVendorSelect').value;
        const vendorName = (vendorSelect === 'manual') ? document.getElementById('mManualVendor').value : vendorSelect;

        const payload = {
            project_name: document.getElementById('mProjectName').value,
            vendor_name: vendorName,
            applicant_name: document.getElementById('mApplicant').value,
            remarks: document.getElementById('mRemarks').value
        };

        try {
            const res = await fetch('/admin/public/index.php/api/public/repair/submit', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({
                    location: payload.project_name, 
                    description: payload.remarks, 
                    reporter: payload.applicant_name,
                    manual_vendor: payload.vendor_name // 我們需要微調控制器來接收這個
                })
            });
            if (res.ok) {
                alert('報修工單已成功發起！');
                closeModal(); fetchData();
            }
        } catch(e) { alert('系統連線異常'); }
        btn.disabled = false; btn.innerText = '確認發起';
    };

    async function addWorkLog(ticketNo) {
        const log = prompt("請輸入需進一步處理的原因或狀況：");
        if (!log) return;
        await fetch('/admin/public/index.php/api/facility/add_log', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ ticket_no: ticketNo, content: log, staff_name: userName })
        });
        alert("已更新進度為：處理中");
        fetchData(); // 重新載入，狀態會變藍色
    }

    async function updateStatus(ticketNo, status) {
        if(!confirm('確認將此案件標記為已處理並結案嗎？')) return;
        await fetch('/admin/public/index.php/api/tickets/update', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ ticket_no: ticketNo, status: status })
        });
        fetchData(); 
    }

    // 初始化行事曆 (保持原有邏輯)
    function initCalendar() {
        calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
            initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
            locale: 'zh-tw',
            headerToolbar: { left: 'prev,next', center: 'title', right: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth' }
        });
        calendar.render();
    }
    function updateCalendarEvents(data) {
        const events = [];
        data.repairs.forEach(t => events.push({ title: "[報修] " + t.project_name, start: t.created_at.split(' ')[0], color: (t.status==='closed'?'#38a169':'#2b6cb0') }));
        data.contracts.forEach(c => events.push({ title: "[定檢] " + c.title, start: c.next_due_date, color: '#dd6b20' }));
        calendar.removeAllEvents(); calendar.addEventSource(events);
    }
    function switchTab(event, paneId) {
        document.querySelectorAll('.tab-item').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.pane').forEach(pane => pane.classList.remove('active'));
        event.currentTarget.classList.add('active');
        document.getElementById(paneId).classList.add('active');
        if (paneId === 'calendar-view') setTimeout(() => { calendar.updateSize(); }, 50);
    }
    function copyPublicLink() {
        navigator.clipboard.writeText(window.location.origin + "/admin/public/index.php/public/repair");
        alert("公開報修網址已複製！");
    }
</script>

</body>
</html>