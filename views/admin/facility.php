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
    <title>修繕採購管理系統</title>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
    <style>
        :root { --primary-navy: #2c3e50; --secondary-grey: #4a5568; --light-bg: #f4f6f8; --border-color: #e2e8f0; --success-green: #38a169; --warning-orange: #dd6b20; --info-blue: #2b6cb0; --purple: #805ad5;}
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
        .btn-edit { background: #fff; border: 1px solid var(--info-blue); color: var(--info-blue); padding: 6px 12px;}

        .list-tools { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .list-filter-select { padding: 6px 12px; border-radius: 4px; border: 1px solid var(--border-color); font-size: 13px; color: var(--primary-navy); font-weight: bold; background: #fff; }
        
        #list-view table, #contract-view table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        #list-view th, #contract-view th, #list-view td, #contract-view td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border-color); font-size: 14px; vertical-align: middle; }
        #list-view th, #contract-view th { background: #f8fafc; color: var(--secondary-grey); }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .toggle-icon { display: none; }
        
        .modal { display:none; position:fixed; z-index:1000; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; padding: 15px; box-sizing: border-box; }
        .modal-content { background:#fff; padding:25px; border-radius:8px; width:100%; max-width:550px; position: relative; max-height: 90vh; overflow-y: auto; }
        .modal-header { font-size: 18px; font-weight:bold; margin-bottom:15px; color: var(--primary-navy); border-bottom: 1px solid #eee; padding-bottom: 10px; display: flex; justify-content: space-between; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 14px; color: var(--secondary-grey); }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        .form-row { display: flex; gap: 10px; }

        #calendar { max-width: 100%; font-size: 13px; background: #fff; }
        .fc-toolbar-title { font-size: 1.4em !important; color: var(--primary-navy); font-weight: bold; }
        .fc-event { cursor: pointer; border: none; border-radius: 3px; padding: 2px 4px; }
        .fc-event-title { font-size: 0.85rem; font-weight: 500; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
        .filter-wrapper { display: flex; overflow-x: auto; gap: 10px; padding-bottom: 15px; margin-bottom: 15px; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
        .filter-wrapper::-webkit-scrollbar { display: none; }
        .filter-pill { white-space: nowrap; padding: 6px 16px; border-radius: 20px; border: 1px solid #ced4da; background: #f8f9fa; color: #6c757d; cursor: pointer; font-size: 13px; font-weight: bold; transition: all 0.2s ease-in-out; user-select: none; }
        .filter-pill:hover { background: #e9ecef; }
        .filter-pill.active[data-id="all"] { background: #343a40; color: #fff; border-color: #343a40; }
        .filter-pill.active.pill-internal { background: var(--info-blue); color: #fff; border-color: var(--info-blue); }
        .filter-pill.active.pill-outsourced { background: var(--purple); color: #fff; border-color: var(--purple); }
        .filter-pill.active.pill-contract { background: var(--warning-orange); color: #fff; border-color: var(--warning-orange); }

        @media (max-width: 768px) {
            #list-view table, #list-view thead, #list-view tbody, #list-view th, #list-view td, #list-view tr,
            #contract-view table, #contract-view thead, #contract-view tbody, #contract-view th, #contract-view td, #contract-view tr { display: block; }
            #list-view thead tr, #contract-view thead tr { display: none; }
            
            tr.repair-row { margin-bottom: 10px; border: 1px solid var(--border-color); border-radius: 6px; padding: 0; overflow: hidden; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); cursor: pointer; }
            tr.repair-row td:not(:first-child) { display: none; text-align: right; padding: 10px; padding-left: 45%; position: relative; border-top: 1px dashed #eee; font-size: 13px; }
            tr.repair-row td:not(:first-child)::before { content: attr(data-label); position: absolute; left: 10px; font-weight: 600; color: #718096; }
            tr.repair-row td:first-child { text-align: left; padding: 15px; background: #f8fafc; font-size: 15px; font-weight: bold; }
            tr.repair-row.expanded td:not(:first-child) { display: block; }
            tr.repair-row.expanded td:first-child { background: #edf2f7; border-bottom: 2px solid var(--primary-navy); }
            tr.repair-row.expanded .toggle-icon { transform: rotate(180deg); }
            
            #contract-view tr { margin-bottom: 15px; border: 1px solid var(--border-color); border-radius: 6px; padding: 5px; }
            #contract-view td { text-align: right; padding-left: 45%; position: relative; border-bottom: 1px dashed #eee; font-size: 13px; }
            #contract-view td::before { content: attr(data-label); position: absolute; left: 10px; font-weight: 600; color: #718096; }
            #contract-view td:first-child { text-align: left; padding: 10px; background: #f8fafc; font-size: 16px; font-weight: bold; }
            #contract-view td:first-child::before { display: none; }
            
            .toggle-icon { display: inline-block; float: right; font-size: 12px; color: #a0aec0; transition: transform 0.3s; margin-top: 2px; }
            .btn-further, .btn-edit { margin-top: 8px; }
            .form-row { flex-direction: column; gap: 0; }
        }
    </style>
</head>
<body>

<div class="modal" id="resolveModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>任務結案處理</span>
            <button onclick="closeModal('resolveModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="resolveForm">
            <input type="hidden" id="rTicketNo">
            <div class="form-group">
                <label>實際完成日期</label>
                <input type="date" id="rDate" required>
            </div>
            <div class="form-group">
                <label>最終花費金額 (TWD) - 若無產生費用請留空</label>
                <input type="number" id="rAmount" placeholder="請填寫實際支出金額">
            </div>
            <div class="form-group">
                <label>結案說明 / 備註紀錄</label>
                <textarea id="rNote" rows="3" placeholder="例如：已更換濾網、或附上維修細節..."></textarea>
            </div>
            <button type="submit" class="btn btn-processed" style="width:100%; margin-top:10px; padding:12px; font-size: 15px;">確認結案</button>
        </form>
    </div>
</div>

<div class="modal" id="repairModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>發起需求申請</span>
            <button onclick="closeModal('repairModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="newRepairForm">
            <div class="form-group">
                <label>需求類別</label>
                <select id="mCategory" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-weight: bold; color: var(--primary-navy);">
                    <option value="[修繕]">設備修繕</option>
                    <option value="[採購]">設備採購</option>
                    <option value="[耗材]">消耗品領用與進貨</option>
                </select>
            </div>
            <div class="form-group">
                <label>項目名稱</label>
                <input type="text" id="mProjectName" placeholder="例如：4F 冷氣維修 / 購買A4紙" required>
            </div>
            <div class="form-group" style="<?= $userRole === 'staff' ? 'display:none;' : '' ?>">
                <label>負責單位/廠商</label>
                <select id="mVendorSelect" onchange="toggleManualInput(this.value, 'mManualVendor')">
                    <option value="內部維修" selected>內部處理</option>
                    <option value="外部廠商">外部廠商</option>
                    <option value="manual">自行輸入名稱...</option>
                </select>
                <input type="text" id="mManualVendor" style="display:none; margin-top:8px;" placeholder="請輸入廠商名稱">
            </div>
            <div class="form-group">
                <label>申請人</label>
                <input type="text" id="mApplicant" value="<?= $userName ?>" readonly style="background:#f8fafc;">
            </div>
            <div class="form-group">
                <label>問題或規格備註</label>
                <textarea id="mRemarks" rows="3" placeholder="請填寫詳細規格或數量需求..."></textarea>
            </div>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal('repairModal')">取消</button>
                <button type="submit" class="btn btn-primary" style="flex:1;">確認發起</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>深度編輯與簽核</span>
            <button onclick="closeModal('editModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="editDetailForm">
            <input type="hidden" id="eTicketNo">
            <div class="form-group">
                <label>項目名稱</label>
                <input type="text" id="eProjectName" readonly style="background:#f8fafc; color:#718096;">
            </div>
            <div class="form-group admin-only">
                <label>變更負責廠商/單位</label>
                <select id="eVendorSelect" onchange="toggleManualInput(this.value, 'eManualVendor')">
                    <option value="內部維修">內部處理</option>
                    <option value="外部廠商">外部廠商</option>
                    <option value="manual">自行輸入名稱...</option>
                </select>
                <input type="text" id="eManualVendor" style="display:none; margin-top:8px;" placeholder="請輸入廠商名稱">
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1;">
                    <label>預計處理日期</label>
                    <input type="date" id="eRepairDate">
                </div>
                <div class="form-group" style="flex:1;">
                    <label>報價總金額 (TWD)</label>
                    <input type="number" id="eAmount" placeholder="請輸入純數字">
                </div>
            </div>
            <div class="form-group admin-only">
                <label>上傳報價單或收據附件 (選填)</label>
                <input type="file" id="eQuoteFile" accept="image/*,.pdf" style="padding: 8px;">
            </div>
            <hr style="border:0; border-top:1px dashed #cbd5e0; margin:20px 0;">
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button type="submit" class="btn btn-primary" style="padding:12px; font-size: 15px;">儲存變更</button>
                <button type="button" class="btn btn-outline" style="padding:12px; color: var(--info-blue); border-color: var(--info-blue);" onclick="generateApprovalLink()">產生主管螢幕簽核連結</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="maintenanceModal">
    <div class="modal-content">
        <div class="modal-header">
            <span id="maintModalTitle">排程設定</span>
            <button onclick="closeModal('maintenanceModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="maintenanceForm">
            <input type="hidden" id="c_id" value="0">
            <div class="form-group">
                <label>任務名稱</label>
                <input type="text" id="c_title" required placeholder="例如：電梯每月定檢">
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1;">
                    <label>負責類型</label>
                    <select id="c_category">
                        <option value="internal">內部同工</option>
                        <option value="external">委外廠商</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>廠商名稱</label>
                    <input type="text" id="c_vendor_name" placeholder="例如：大業電梯">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1;">
                    <label>執行週期</label>
                    <select id="c_frequency">
                        <option value="weekly">每週</option>
                        <option value="monthly">每月</option>
                        <option value="quarterly">每季</option>
                        <option value="yearly">每年</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>下次執行日期</label>
                    <input type="date" id="c_next_due_date" required>
                </div>
            </div>
            <div style="display:flex; justify-content:space-between; margin-top:20px;">
                <button type="button" class="btn btn-danger" id="btnDeleteMaintenance" style="display:none;" onclick="deleteMaintenance()">刪除排程</button>
                <div style="margin-left:auto;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('maintenanceModal')">取消</button>
                    <button type="submit" class="btn btn-primary">儲存設定</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="header">
    <h1>大樓修繕與採購管理系統</h1>
    <div style="display: flex; gap: 8px; align-items: center;">
        <span style="font-size: 14px; font-weight: bold; color: var(--info-blue);">您好，<?= $userName ?></span>
        <a href="/admin/public/index.php/dashboard" class="btn btn-outline" style="text-decoration:none; color:var(--primary-navy); border-color:var(--primary-navy);">[ 回總部 ]</a>
        <button class="btn btn-outline admin-only" onclick="copyPublicLink()">[ 公開連結 ]</button>
        <button class="btn btn-primary" onclick="openRepairModal()">[ + 發起需求 ]</button>
        <a href="/admin/public/index.php/logout" class="btn btn-danger" style="text-decoration:none;">[ 登出 ]</a>
    </div>
</div>

<div class="tabs">
    <div class="tab-item active" onclick="switchTab(event, 'list-view')">處理進度</div>
    <div class="tab-item" onclick="switchTab(event, 'contract-view')">定期保養</div>
    <div class="tab-item" onclick="switchTab(event, 'calendar-view')">行事曆</div>
</div>

<div class="tab-content">
    <div id="list-view" class="pane active">
        <div class="list-tools">
            <div></div>
            <select id="repairListFilter" class="list-filter-select" onchange="applyListFilter()">
                <option value="all">顯示全部項目</option>
                <option value="internal">只顯示內部處理</option>
                <option value="outsourced">只顯示委外與採購</option>
            </select>
        </div>
        <table>
            <thead>
                <tr>
                    <th>項目名稱</th>
                    <th>負責廠商</th>
                    <th>費用</th>
                    <th>目前狀態</th>
                    <th>預計日期</th>
                    <th style="min-width: 260px;">進度更新</th>
                </tr>
            </thead>
            <tbody id="repairList"></tbody>
        </table>
    </div>

    <div id="contract-view" class="pane">
        <div class="list-tools" style="justify-content: flex-end;">
            <button class="btn btn-primary admin-only" onclick="openMaintenanceModal()">+ 新增保養排程</button>
        </div>
        <table>
            <thead>
                <tr>
                    <th>任務名稱</th>
                    <th>頻率</th>
                    <th>下次執行日</th>
                    <th>負責對象</th>
                    <th style="min-width: 180px;">管理</th>
                </tr>
            </thead>
            <tbody id="contractList"></tbody>
        </table>
    </div>

    <div id="calendar-view" class="pane" style="padding-top: 5px;">
        <div class="filter-wrapper" id="calendar-filters">
            <button class="filter-pill active" data-id="all">全部顯示</button>
            <button class="filter-pill pill-internal" data-id="internal">內部處理</button>
            <button class="filter-pill pill-outsourced" data-id="outsourced">委外/採購</button>
            <button class="filter-pill pill-contract" data-id="contract">定期保養</button>
        </div>
        <div id='calendar'></div>
    </div>
</div>

<script>
    const userRole = '<?= $userRole ?>';
    const userName = '<?= $userName ?>';
    let calendar;
    let isCalendarRendered = false; 
    let allRepairs = [];
    let allContracts = [];
    let calendarEventsData = []; 

    document.addEventListener('DOMContentLoaded', function() {
        fetchData();
        initFilterPills();
    });

    async function fetchData() {
        try {
            const response = await fetch('/admin/public/index.php/api/facility/overview');
            const result = await response.json();
            if (result.status === 'success') {
                allRepairs = result.data.repairs || [];
                allContracts = result.data.contracts || [];
                applyListFilter();
                renderContracts(allContracts);
                buildCalendarEvents(result.data);
                initCalendar(); 
            }
        } catch (e) { console.error('載入失敗:', e); }
    }

    function toggleMobileRow(row) {
        if (window.innerWidth <= 768) { row.classList.toggle('expanded'); }
    }

    // ==========================================
    // 修繕與採購管理 (Track C)
    // ==========================================

    function applyListFilter() {
        const filterVal = document.getElementById('repairListFilter').value;
        const filteredData = allRepairs.filter(t => {
            const isInternal = (t.vendor_name === '內部維修' || !t.vendor_name || t.vendor_name === '');
            if (filterVal === 'internal' && !isInternal) return false;
            if (filterVal === 'outsourced' && isInternal) return false;
            return true;
        });
        renderRepairs(filteredData);
    }

    function renderRepairs(data) {
        const tbody = document.getElementById('repairList');
        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:#a0aec0;">目前無任何資料</td></tr>';
            return;
        }

        tbody.innerHTML = data.map(t => {
            let badgeStyle = "background:#edf2f7; color:#4a5568;"; 
            if(t.status === 'processing') badgeStyle = "background:#ebf8ff; color:#2b6cb0;";
            if(t.status === 'closed') badgeStyle = "background:#f0fff4; color:#38a169;";

            const statusLabel = (t.status === 'processing') ? '處理中' : (t.status === 'closed' ? '已結案' : '待處理');
            const amountDisplay = t.amount ? `$${Number(t.amount).toLocaleString()}` : '<span style="color:#a0aec0;">尚未報價</span>';
            const dateDisplay = t.start_date || t.created_at.split(' ')[0];
            const isInternal = (t.vendor_name === '內部維修' || !t.vendor_name || t.vendor_name === '');
            const hintText = isInternal ? '' : '<span class="mobile-status-hint">(委外處理中)</span>';

            let actionHtml = '';
            if (t.status === 'closed') {
                actionHtml = '<span style="color:#718096; margin-right:10px;">- 已完成 -</span>';
            } else if (userRole === 'staff' && !isInternal) {
                actionHtml = '<span style="color:#a0aec0; font-style:italic;">委外處理中</span>';
            } else {
                actionHtml = `
                    <button class="btn btn-processed" onclick="event.stopPropagation(); openResolveModal('${t.ticket_no}')">已處理</button>
                    <button class="btn btn-further" onclick="event.stopPropagation(); addWorkLog('${t.ticket_no}')">需進一步處理</button>
                `;
            }

            let displayProjectName = t.project_name;
            if (displayProjectName.includes('[採購]')) displayProjectName = displayProjectName.replace('[採購]', '<span style="color:#dd6b20;">[採購]</span>');
            else if (displayProjectName.includes('[耗材]')) displayProjectName = displayProjectName.replace('[耗材]', '<span style="color:#805ad5;">[耗材]</span>');
            else if (displayProjectName.includes('[修繕]')) displayProjectName = displayProjectName.replace('[修繕]', '<span style="color:#2b6cb0;">[修繕]</span>');

            return `
            <tr class="repair-row" onclick="toggleMobileRow(this)">
                <td data-label="項目名稱"><strong>${displayProjectName}</strong> ${hintText}<span class="toggle-icon">▼</span></td>
                <td data-label="負責廠商">${t.vendor_name || '內部處理'}</td>
                <td data-label="報價費用">${amountDisplay}</td>
                <td data-label="狀態"><span class="badge" style="${badgeStyle}">${statusLabel}</span></td>
                <td data-label="預計日期">${dateDisplay}</td>
                <td data-label="管理操作">
                    ${actionHtml}
                    ${userRole === 'admin' ? `<button class="btn btn-edit btn-outline" onclick="event.stopPropagation(); openEditModal('${t.ticket_no}')">深度編輯</button>` : ''}
                </td>
            </tr>
        `}).join('');
    }

    // ==========================================
    // 結案與編輯彈窗邏輯
    // ==========================================

    function openResolveModal(ticketNo) {
        const t = allRepairs.find(x => x.ticket_no === ticketNo);
        if (!t) return;
        document.getElementById('resolveForm').reset();
        document.getElementById('rTicketNo').value = t.ticket_no;
        // 預設日期為今天
        document.getElementById('rDate').value = new Date().toISOString().split('T')[0];
        // 如果已經有報價，自動帶入
        document.getElementById('rAmount').value = t.amount || '';
        document.getElementById('resolveModal').style.display = 'flex';
    }

    document.getElementById('resolveForm').onsubmit = async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        btn.disabled = true; btn.innerText = '處理中...';
        
        const data = {
            ticket_no: document.getElementById('rTicketNo').value,
            resolve_date: document.getElementById('rDate').value,
            amount: document.getElementById('rAmount').value,
            note: document.getElementById('rNote').value,
            processed_by: userName
        };

        try {
            const res = await fetch('/admin/public/index.php/api/facility/resolve', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if (res.ok && result.status === 'success') {
                alert('結案成功！');
                closeModal('resolveModal');
                fetchData();
            } else {
                alert('結案失敗：' + (result.error || '未知錯誤'));
            }
        } catch(err) {
            alert('系統連線異常');
        }
        btn.disabled = false; btn.innerText = '確認結案';
    };

    function openEditModal(ticketNo) {
        const t = allRepairs.find(x => x.ticket_no === ticketNo);
        if (!t) return;
        document.getElementById('eTicketNo').value = t.ticket_no;
        document.getElementById('eProjectName').value = t.project_name;
        document.getElementById('eAmount').value = t.amount || '';
        document.getElementById('eRepairDate').value = t.start_date || '';
        const selectEl = document.getElementById('eVendorSelect');
        const manualEl = document.getElementById('eManualVendor');
        const vName = t.vendor_name || '內部維修';
        let found = Array.from(selectEl.options).some(opt => opt.value === vName);
        if (found) { selectEl.value = vName; manualEl.style.display = 'none'; } 
        else { selectEl.value = 'manual'; manualEl.value = vName; manualEl.style.display = 'block'; }
        document.getElementById('editModal').style.display = 'flex';
    }

    document.getElementById('editDetailForm').onsubmit = async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        btn.disabled = true; btn.innerText = '儲存中...';
        const vendorSelect = document.getElementById('eVendorSelect').value;
        const vendorName = (vendorSelect === 'manual') ? document.getElementById('eManualVendor').value : vendorSelect;
        
        const formData = new FormData();
        formData.append('ticket_no', document.getElementById('eTicketNo').value);
        formData.append('vendor_name', vendorName);
        formData.append('amount', document.getElementById('eAmount').value);
        formData.append('repair_date', document.getElementById('eRepairDate').value);

        try {
            const res = await fetch('/admin/public/index.php/api/facility/update_detail', { method: 'POST', body: formData });
            const result = await res.json();
            if (res.ok && result.status === 'success') { 
                alert('編輯成功！'); 
                closeModal('editModal'); 
                fetchData(); 
            } else { 
                alert('儲存失敗：' + (result.error || '')); 
            }
        } catch(e) { alert('系統連線異常'); }
        btn.disabled = false; btn.innerText = '儲存變更';
    };

    // ==========================================
    // 定期保養管理 (Track D)
    // ==========================================

    function renderContracts(data) {
        const tbody = document.getElementById('contractList');
        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:30px; color:#a0aec0;">目前無定期保養項目</td></tr>';
            return;
        }

        tbody.innerHTML = data.map(c => {
            const isExternal = c.category === 'external';
            const categoryBadge = isExternal 
                ? '<span class="badge" style="background:#f6e05e; color:#744210;">委外廠商</span>'
                : '<span class="badge" style="background:#e2e8f0; color:#4a5568;">內部同工</span>';

            const isOverdue = new Date(c.next_due_date) < new Date();
            const dateColor = isOverdue ? 'color:#e53e3e; font-weight:bold;' : 'color:var(--primary-navy);';

            return `
            <tr class="repair-row" onclick="toggleMobileRow(this)">
                <td data-label="任務名稱"><strong>${c.title}</strong> ${categoryBadge}<span class="toggle-icon">▼</span></td>
                <td data-label="執行週期">${translateFreq(c.frequency)}</td>
                <td data-label="下次執行日" style="${dateColor}">${c.next_due_date}</td>
                <td data-label="負責對象">${c.vendor_name || '內部同工'}</td>
                <td data-label="管理操作">
                    ${(userRole === 'admin' || !isExternal) ? 
                        `<button class="btn btn-processed" onclick="event.stopPropagation(); completeMaintenance(${c.id})">確認完工</button>` : 
                        `<span style="color:#a0aec0;">等待回報</span>`
                    }
                    ${userRole === 'admin' ? `<button class="btn btn-outline" style="margin-left:5px;" onclick="event.stopPropagation(); openMaintenanceModal(${c.id})">設定</button>` : ''}
                </td>
            </tr>
            `;
        }).join('');
    }

    function translateFreq(f) {
        const map = { 'weekly': '每週', 'monthly': '每月', 'quarterly': '每季', 'yearly': '每年' };
        return map[f] || f;
    }

    function openMaintenanceModal(id = null) {
        document.getElementById('maintenanceForm').reset();
        document.getElementById('btnDeleteMaintenance').style.display = id ? 'block' : 'none';
        document.getElementById('maintModalTitle').innerText = id ? '編輯定期保養排程' : '新增定期保養排程';
        document.getElementById('c_id').value = id || 0;

        if (id) {
            const task = allContracts.find(c => c.id == id);
            if (task) {
                document.getElementById('c_title').value = task.title;
                document.getElementById('c_category').value = task.category;
                document.getElementById('c_vendor_name').value = task.vendor_name || '';
                document.getElementById('c_frequency').value = task.frequency;
                document.getElementById('c_next_due_date').value = task.next_due_date;
            }
        }
        document.getElementById('maintenanceModal').style.display = 'flex';
    }

    document.getElementById('maintenanceForm').onsubmit = async (e) => {
        e.preventDefault();
        const data = {
            id: document.getElementById('c_id').value,
            title: document.getElementById('c_title').value,
            category: document.getElementById('c_category').value,
            vendor_name: document.getElementById('c_vendor_name').value,
            frequency: document.getElementById('c_frequency').value,
            next_due_date: document.getElementById('c_next_due_date').value
        };

        try {
            const res = await fetch('/admin/public/index.php/api/maintenance/save', {
                method: 'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if(result.status === 'success') {
                closeModal('maintenanceModal');
                fetchData(); 
            } else { alert('儲存失敗：' + result.error); }
        } catch(err) { alert('連線異常'); }
    };

    async function deleteMaintenance() {
        const id = document.getElementById('c_id').value;
        if(!confirm('確認要刪除此項定期保養排程嗎？此動作無法復原。')) return;
        try {
            const res = await fetch('/admin/public/index.php/api/maintenance/delete', {
                method: 'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({ id: id })
            });
            const result = await res.json();
            if(result.status === 'success') {
                closeModal('maintenanceModal');
                fetchData(); 
            } else { alert('刪除失敗：' + result.error); }
        } catch(err) { alert('連線異常'); }
    }

    async function completeMaintenance(id) {
        if(!confirm('確認此週期的保養工作已按表完成嗎？系統將自動產生下一個週期的日期。')) return;
        try {
            const res = await fetch('/admin/public/index.php/api/maintenance/complete', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ id: id, staff_name: userName })
            });
            if (res.ok) { alert('紀錄成功！已自動更新下次執行日。'); fetchData(); }
        } catch(e) { alert('連線異常'); }
    }

    // ==========================================
    // 基礎 UI 與共用事件處理
    // ==========================================

    function openRepairModal() { 
        document.getElementById('newRepairForm').reset();
        document.getElementById('mManualVendor').style.display = 'none';
        document.getElementById('repairModal').style.display = 'flex'; 
    }
    function closeModal(modalId) { document.getElementById(modalId).style.display = 'none'; }
    function toggleManualInput(val, inputId) { document.getElementById(inputId).style.display = (val === 'manual') ? 'block' : 'none'; }

    document.getElementById('newRepairForm').onsubmit = async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        btn.disabled = true; btn.innerText = '處理中...';
        const categoryPrefix = document.getElementById('mCategory').value;
        const combinedProjectName = categoryPrefix + ' ' + document.getElementById('mProjectName').value;
        const vendorSelect = document.getElementById('mVendorSelect') ? document.getElementById('mVendorSelect').value : '內部維修';
        const vendorName = (vendorSelect === 'manual') ? document.getElementById('mManualVendor').value : vendorSelect;
        try {
            const res = await fetch('/admin/public/index.php/api/public/repair/submit', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({
                    location: combinedProjectName, 
                    description: document.getElementById('mRemarks').value, 
                    reporter: document.getElementById('mApplicant').value,
                    manual_vendor: vendorName 
                })
            });
            const result = await res.json();
            if (res.ok && result.status === 'success') { alert('需求單已成功發起！'); closeModal('repairModal'); fetchData(); } 
            else { alert('發起失敗：' + (result.error || '未知錯誤')); }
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
        alert("已更新進度為：處理中"); fetchData(); 
    }

    function initFilterPills() {
        const pills = document.querySelectorAll('.filter-pill');
        const btnAll = document.querySelector('.filter-pill[data-id="all"]');
        pills.forEach(pill => {
            pill.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                if (id === 'all') { pills.forEach(p => p.classList.remove('active')); this.classList.add('active'); } 
                else { btnAll.classList.remove('active'); this.classList.toggle('active'); if (!document.querySelector('.filter-pill:not([data-id=\"all\"]).active')) { btnAll.classList.add('active'); } }
                applyCalendarFilter();
            });
        });
    }

    function initCalendar() {
        if(calendar) calendar.destroy();
        calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
            initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
            locale: 'zh-tw',
            headerToolbar: { left: 'prev,next today', center: 'title', right: window.innerWidth < 768 ? 'dayGridMonth,listWeek' : 'dayGridMonth,timeGridWeek' },
            buttonText: { today: '今日', month: '月檢視', week: '週檢視', listWeek: '清單' },
            height: 'auto',
            eventDisplay: 'block',
            displayEventTime: false,
            eventClick: function(info) {
                const props = info.event.extendedProps;
                let msg = '【任務詳細資訊】\n\n' + '項目：' + info.event.title.replace(/\[.*?\]\s*/, '') + '\n' + '日期：' + info.event.start.toLocaleDateString() + '\n';
                if(props.type === 'repair') { msg += '申請人：' + (props.applicant || '無') + '\n' + '廠商：' + (props.vendor || '內部處理') + '\n' + '狀態：' + props.statusText; } 
                else { msg += '頻率：' + props.freq + '\n' + '廠商：' + (props.vendor || '未指定'); }
                alert(msg);
            }
        });
    }
    
    function buildCalendarEvents(data) {
        calendarEventsData = [];
        data.repairs.forEach(t => {
            let statusText = (t.status === 'processing') ? '處理中' : (t.status === 'closed' ? '已結案' : '待處理');
            let isInternal = (t.vendor_name === '內部維修' || !t.vendor_name || t.vendor_name === '');
            let eventColor = (t.status === 'closed') ? '#38a169' : (isInternal ? '#2b6cb0' : '#805ad5');
            calendarEventsData.push({ title: "[需求] " + t.project_name, start: t.start_date || t.created_at.split(' ')[0], color: eventColor, extendedProps: { type: 'repair', vendor: t.vendor_name, applicant: t.applicant_name, statusText: statusText, isInternal: isInternal } });
        });
        if(data.contracts) {
            data.contracts.forEach(c => { calendarEventsData.push({ title: "[定檢] " + c.title, start: c.next_due_date, color: '#dd6b20', allDay: true, extendedProps: { type: 'contract', vendor: c.vendor_name, freq: c.frequency } }); });
        }
    }

    function applyCalendarFilter() {
        if(!calendar) return;
        const activePills = Array.from(document.querySelectorAll('.filter-pill.active')).map(p => p.getAttribute('data-id'));
        let filteredEvents = calendarEventsData;
        if (!activePills.includes('all')) {
            filteredEvents = calendarEventsData.filter(e => {
                if (e.extendedProps.type === 'contract') return activePills.includes('contract');
                if (e.extendedProps.type === 'repair') { if (e.extendedProps.isInternal) return activePills.includes('internal'); else return activePills.includes('outsourced'); }
                return false;
            });
        }
        calendar.removeAllEvents(); 
        calendar.addEventSource(filteredEvents);
    }
    
    function switchTab(event, paneId) {
        document.querySelectorAll('.tab-item').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.pane').forEach(pane => pane.classList.remove('active'));
        event.currentTarget.classList.add('active');
        document.getElementById(paneId).classList.add('active');
        
        if (paneId === 'calendar-view') {
            setTimeout(() => { 
                if(calendar) {
                    if (!isCalendarRendered) {
                        calendar.render(); 
                        applyCalendarFilter(); 
                        isCalendarRendered = true;
                    } else {
                        calendar.updateSize(); 
                    }
                }
            }, 50);
        }
    }
    
    function copyPublicLink() {
        navigator.clipboard.writeText(window.location.origin + "/admin/public/index.php/public/repair");
        alert("公開需求網址已複製！");
    }
</script>

</body>
</html>