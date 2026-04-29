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
    <title>大樓營運管理系統</title>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
    <style>
        :root { --primary-navy: #1a202c; --secondary-grey: #4a5568; --light-bg: #f7fafc; --border-color: #e2e8f0; --success-green: #38a169; --warning-orange: #dd6b20; --info-blue: #2b6cb0; --purple: #805ad5; --teal: #319795; }
        body { font-family: "Inter", "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: var(--light-bg); margin: 0; padding: 15px; color: #2d3748; line-height: 1.5; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid var(--primary-navy); padding-bottom: 10px; flex-wrap: wrap; gap: 10px; }
        h1 { font-size: 20px; color: var(--primary-navy); margin: 0; font-weight: 700; }
        .admin-only { display: <?= $userRole === 'admin' ? 'inline-block' : 'none !important' ?>; }
        
        .tabs { display: flex; gap: 5px; margin-bottom: -1px; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; }
        .tab-item { padding: 10px 15px; background: #edf2f7; border: 1px solid var(--border-color); border-bottom: none; border-radius: 6px 6px 0 0; cursor: pointer; font-weight: 600; font-size: 14px; color: var(--secondary-grey); }
        .tab-item.active { background: #fff; color: var(--primary-navy); border-top: 3px solid var(--primary-navy); padding-bottom: 11px; }
        .tab-content { background: #fff; border: 1px solid var(--border-color); border-radius: 0 6px 6px 6px; padding: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); min-height: 400px; }
        .pane { display: none; }
        .pane.active { display: block; }
        
        .btn { padding: 8px 14px; border-radius: 4px; font-weight: 600; font-size: 13px; cursor: pointer; border: 1px solid transparent; text-decoration: none; display: inline-block; text-align: center; box-sizing: border-box; }
        .btn-primary { background: var(--primary-navy); color: #fff; border-color: var(--primary-navy); }
        .btn-processed { background: var(--success-green); color: #fff; border-color: var(--success-green); }
        .btn-further { background: var(--warning-orange); color: #fff; border-color: var(--warning-orange); }
        .btn-outline { background: transparent; border-color: var(--border-color); color: var(--secondary-grey); }
        .btn-danger { background: transparent; color: #c53030; border-color: #feb2b2; }
        
        .list-tools { display: flex; justify-content: flex-start; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px; }
        .list-filter-select { padding: 8px 12px; border-radius: 4px; border: 1px solid var(--border-color); font-size: 13px; color: var(--primary-navy); font-weight: 600; background: #fff; flex: 1; min-width: 140px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border-color); font-size: 14px; }
        th { background: #f8fafc; color: var(--secondary-grey); font-weight: 600; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        
        .modal { display:none; position:fixed; z-index:1000; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; padding: 15px; box-sizing: border-box; }
        .modal-content { background:#fff; padding:25px; border-radius:8px; width:100%; max-width:550px; position: relative; max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 13px; color: var(--secondary-grey); }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; box-sizing: border-box; font-size: 14px; }

        /* 行事曆相關樣式 (PC版) */
        #calendar { max-width: 100%; font-size: 13px; background: #fff; }
        .fc-toolbar-title { font-size: 1.4em !important; color: var(--primary-navy); font-weight: bold; }
        .fc-event { cursor: pointer; border: none; border-radius: 3px; padding: 2px 4px; }
        .fc-event-title { font-size: 0.85rem; font-weight: 500; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
        
        /* 篩選標籤 (改為 flex-wrap 自動換行，不再橫向溢出) */
        .filter-wrapper { display: flex; flex-wrap: wrap; gap: 8px; padding-bottom: 10px; margin-bottom: 15px; }
        .filter-pill { padding: 6px 16px; border-radius: 20px; border: 1px solid #ced4da; background: #f8f9fa; color: #6c757d; cursor: pointer; font-size: 13px; font-weight: bold; transition: all 0.2s ease-in-out; user-select: none; }
        .filter-pill:hover { background: #e9ecef; }
        .filter-pill.active[data-id="all"] { background: #343a40; color: #fff; border-color: #343a40; }
        .filter-pill.active.pill-internal { background: var(--info-blue); color: #fff; border-color: var(--info-blue); }
        .filter-pill.active.pill-outsourced { background: var(--purple); color: #fff; border-color: var(--purple); }
        .filter-pill.active.pill-contract { background: var(--warning-orange); color: #fff; border-color: var(--warning-orange); }

        /* ==========================================
           手機版深度優化
           ========================================== */
        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: stretch; border-bottom: none; gap: 10px; }
            .header > div { display: flex; flex-direction: column; gap: 8px; width: 100%; }
            .header > div .btn { width: 100%; margin: 0; box-sizing: border-box; text-align: center; padding: 12px; }
            .header > div span { text-align: center; }
            
            /* 下拉選單改為雙欄網格排列 */
            .list-tools { flex-direction: row; flex-wrap: wrap; align-items: stretch; gap: 10px; }
            .list-filter-select { width: calc(50% - 5px); min-width: 0; box-sizing: border-box; padding: 10px 8px; font-size: 14px; }

            /* 嚴格限制防疊字的 Flexbox 表格轉換，不影響 FullCalendar 行事曆 */
            #list-view table, #list-view thead, #list-view tbody, #list-view th, #list-view td, #list-view tr,
            #contract-view table, #contract-view thead, #contract-view tbody, #contract-view th, #contract-view td, #contract-view tr { display: block; }
            #list-view thead tr, #contract-view thead tr { display: none; }
            
            tr.repair-row { margin-bottom: 15px; border: 1px solid var(--border-color); border-radius: 8px; padding: 0; overflow: hidden; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05); cursor: pointer; }
            
            tr.repair-row td:first-child { display: block; text-align: left; padding: 15px; background: #f8fafc; font-size: 15px; font-weight: 700; border-bottom: 1px solid var(--border-color); border-radius: 8px 8px 0 0; }
            tr.repair-row td:first-child::before { display: none; }
            
            /* 隱藏區塊預設 (加上 !important 蓋過 ID 權重) */
            tr.repair-row td:not(:first-child) { display: none !important; padding: 12px 15px; border-bottom: 1px dashed #edf2f7; font-size: 13px; }
            
            /* 展開時使用 Flexbox 彈性排版 (加上 !important 保證展開) */
            tr.repair-row.expanded td:not(:first-child) { 
                display: flex !important; 
                justify-content: space-between; 
                align-items: center; 
                text-align: right; 
                word-break: break-word; 
            }
            tr.repair-row td:not(:first-child)::before { content: attr(data-label); font-weight: 600; color: #718096; text-align: left; margin-right: 15px; white-space: nowrap; flex-shrink: 0; }
            
            tr.repair-row.expanded td[data-label="管理操作"] { flex-direction: column; align-items: stretch; background: #fcfcfc; border-radius: 0 0 8px 8px; border-bottom: none; }
            tr.repair-row td[data-label="管理操作"]::before { align-self: flex-start; margin-bottom: 10px; color: var(--primary-navy); }
            tr.repair-row td[data-label="管理操作"] .btn { display: block; width: 100%; margin-bottom: 8px; padding: 12px; box-sizing: border-box; text-align: center; }
            tr.repair-row td[data-label="管理操作"] .btn:last-child { margin-bottom: 0; }
            tr.repair-row td[data-label="管理操作"] span { text-align: center; display: block; margin-bottom: 8px; }
            
            tr.repair-row.expanded td:first-child { background: #edf2f7; border-bottom: 2px solid var(--primary-navy); }
            .toggle-icon { display: inline-block; float: right; font-size: 12px; color: #a0aec0; transition: transform 0.3s; margin-top: 3px; }
            tr.repair-row.expanded .toggle-icon { transform: rotate(180deg); }
            
            .form-row { flex-direction: column; gap: 0; }
            .modal-content { padding: 20px 15px; }
            .modal-content form > div[style*="display:flex"] { flex-direction: column !important; align-items: stretch !important; gap: 10px !important; }
            .modal-content form > div[style*="display:flex"] .btn, .modal-content form > div[style*="display:flex"] > div { width: 100% !important; margin: 0 !important; padding: 12px; box-sizing: border-box; }
        }
    </style>
</head>
<body>

<div class="modal" id="resolveModal">
    <div class="modal-content">
        <div class="modal-header" style="font-weight:bold; margin-bottom:15px;">任務結案處理</div>
        <form id="resolveForm">
            <input type="hidden" id="rTicketNo">
            <div class="form-group">
                <label>實際完成日期</label>
                <input type="date" id="rDate" required>
            </div>
            <div class="form-group">
                <label>最終花費金額 (TWD)</label>
                <input type="number" id="rAmount" placeholder="請填寫金額，無費用請留空">
            </div>
            <div class="form-group">
                <label>結案說明 / 備註</label>
                <textarea id="rNote" rows="3" placeholder="請填寫維修細節..."></textarea>
            </div>
            <div style="display:flex; gap:10px;">
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal('resolveModal')">取消</button>
                <button type="submit" class="btn btn-processed" style="flex:1;">確認結案</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="repairModal">
    <div class="modal-content">
        <div class="modal-header" style="font-weight:bold; margin-bottom:15px;">發起需求申請</div>
        <form id="newRepairForm">
            <div class="form-group">
                <label>需求類別</label>
                <select id="mCategory">
                    <option value="[修繕]">設備修繕</option>
                    <option value="[採購]">設備採購</option>
                    <option value="[耗材]">消耗品採購</option>
                    <option value="[行政]" class="admin-only">行政庶務</option> </select>
                </select>
            </div>
            <div class="form-group">
                <label>項目名稱</label>
                <input type="text" id="mProjectName" required placeholder="請輸入項目名稱">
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
                <input type="text" id="mApplicant" value="<?= $userName ?>" readonly style="background:#f8fafc; color:#718096;">
            </div>

            <div class="form-group">
                <label>週期設定 (選填)</label>
                <select id="mFrequency" onchange="toggleCustomWeeks('mFrequency', 'mCustomArea')">
                    <option value="none">單次任務 (無週期)</option>
                    <option value="daily">每天</option>
                    <option value="weekly">每週</option>
                    <option value="monthly">每月</option>
                    <option value="quarterly">每季</option>
                    <option value="yearly">每年</option>
                    <option value="custom">自訂週數</option>
                </select>
            </div>

            <div id="mCustomArea" class="form-group" style="display:none;">
                <label>每幾週執行一次？</label>
                <input type="number" id="mCustomWeeks" placeholder="例如：2 (代表每兩週)" min="1">
            </div>

            <div class="form-group">
                <label>問題或規格備註</label>
                <textarea id="mRemarks" rows="3" placeholder="請詳細說明內容..."></textarea>
            </div>
            <div style="display:flex; gap:10px; margin-top:15px;">
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal('repairModal')">取消</button>
                <button type="submit" class="btn btn-primary" style="flex:1;">確認發起</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header" style="font-weight:bold; margin-bottom:15px;">深度編輯與管理</div>
        <form id="editDetailForm">
            <input type="hidden" id="eTicketNo">
            <div class="form-group">
                <label>項目名稱</label>
                <input type="text" id="eProjectName" readonly style="background:#f8fafc;">
            </div>
            <div class="form-group admin-only">
                <label>變更負責單位</label>
                <select id="eVendorSelect" onchange="toggleManualInput(this.value, 'eManualVendor')">
                    <option value="內部維修">內部處理</option>
                    <option value="外部廠商">外部廠商</option>
                    <option value="manual">自行輸入名稱...</option>
                </select>
                <input type="text" id="eManualVendor" style="display:none; margin-top:8px;">
            </div>
            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label>預計處理日期</label>
                    <input type="date" id="eRepairDate">
                </div>
                <div class="form-group" style="flex:1;">
                    <label>報價金額</label>
                    <input type="number" id="eAmount">
                </div>
                <div class="form-group">
                    <label>週期設定</label>
                    <select id="eFrequency" onchange="toggleCustomWeeks('eFrequency', 'eCustomArea')">
                        <option value="none">單次任務</option>
                        <option value="daily">每天</option>
                        <option value="weekly">每週</option>
                        <option value="monthly">每月</option>
                        <option value="quarterly">每季</option>
                        <option value="yearly">每年</option>
                        <option value="custom">自訂週數</option>
                    </select>
                </div>
                <div id="eCustomArea" class="form-group" style="display:none;">
                    <label>每幾週執行一次？</label>
                    <input type="number" id="eCustomWeeks" min="1">
                </div>
            </div>
            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-top:20px;">
                <div class="admin-only" style="display:flex; gap:5px;">
                    <button type="button" class="btn btn-danger" onclick="deleteRepairTicket()">刪除</button>
                    <button type="button" class="btn btn-outline" onclick="archiveRepairTicket()">封存此單</button>
                </div>
                <button type="submit" class="btn btn-primary">儲存變更</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="maintenanceModal">
    <div class="modal-content">
        <div class="modal-header">
            <span id="maintModalTitle" style="font-weight:bold;">排程設定</span>
            <button onclick="closeModal('maintenanceModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="maintenanceForm">
            <input type="hidden" id="c_id" value="0">
            <div class="form-group">
                <label>任務名稱</label>
                <input type="text" id="c_title" required placeholder="例如：電梯每月定檢">
            </div>
            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label>任務類別</label>
                    <select id="c_category">
                        <option value="internal">內部行政/請款</option>
                        <option value="external">外部合約/維修</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>廠商名稱</label>
                    <input type="text" id="c_vendor_name" placeholder="例如：大業電梯">
                </div>
            </div>
            <div style="display:flex; gap:10px;">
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
            <div style="display:flex; gap: 10px; margin-top:20px; flex-wrap: wrap;">
                <button type="button" class="btn btn-danger" id="btnDeleteMaintenance" style="display:none; flex:1;" onclick="deleteMaintenance()">刪除排程</button>
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal('maintenanceModal')">取消</button>
                <button type="submit" class="btn btn-primary" style="flex:1;">儲存設定</button>
            </div>
        </form>
    </div>
</div>

<div class="header">
    <h1>大樓修繕與採購管理系統</h1>
    <div>
        <span style="font-size: 14px; font-weight: 600; color: var(--info-blue); padding-right: 10px;">使用者：<?= $userName ?></span>
        <a href="/admin/public/index.php/dashboard" class="btn btn-outline admin-only">回總部</a>
        <button class="btn btn-primary" onclick="openRepairModal()">+ 發起需求</button>
        <a href="/admin/public/index.php/logout" class="btn btn-danger">登出</a>
    </div>
</div>

<div class="tabs">
    <div class="tab-item active" onclick="switchTab(event, 'list-view')">處理進度</div>
    <div class="tab-item" onclick="switchTab(event, 'contract-view')">定期任務/請款</div>
    <div class="tab-item" onclick="switchTab(event, 'calendar-view')">行事曆</div>
</div>

<div class="tab-content">
    <div id="list-view" class="pane active">
        <div class="list-tools">
            <select id="filterCategory" class="list-filter-select" onchange="applyListFilter()">
                <option value="all">所有類別</option>
                <option value="[修繕]">設備修繕</option>
                <option value="[採購]">設備採購</option>
                <option value="[耗材]">消耗品</option>
                <option value="[行政]" class="admin-only">行政庶務</option>
            </select>
            <select id="filterVendor" class="list-filter-select" onchange="applyListFilter()">
                <option value="all">所有處理方</option>
                <option value="internal">內部處理</option>
                <option value="outsourced">委外/外購</option>
            </select>
            <select id="filterStatus" class="list-filter-select" onchange="applyListFilter()">
                <option value="active">運行中任務</option>
                <option value="all">顯示全部(含封存)</option>
            </select>
        </div>

        <div style="margin-top: 15px; margin-bottom: 10px; font-weight: bold; color: var(--primary-navy); border-left: 4px solid var(--info-blue); padding-left: 10px; font-size: 16px;">一般單次任務</div>
        <table>
            <thead>
                <tr>
                    <th>項目名稱</th>
                    <th>負責廠商</th>
                    <th>狀態</th>
                    <th>預計日期</th>
                    <th>管理操作</th>
                </tr>
            </thead>
            <tbody id="repairList"></tbody>
        </table>

        <div style="margin-top: 35px; margin-bottom: 10px; font-weight: bold; color: var(--teal); border-left: 4px solid var(--teal); padding-left: 10px; font-size: 16px;">週期性任務 (自動排程)</div>
        <table>
            <thead>
                <tr>
                    <th>項目名稱</th>
                    <th>負責廠商</th>
                    <th>狀態</th>
                    <th>預計日期</th>
                    <th>管理操作</th>
                </tr>
            </thead>
            <tbody id="periodicList"></tbody>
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
                    <th>管理操作</th>
                </tr>
            </thead>
            <tbody id="contractList"></tbody>
        </table>
    </div>

    <div id="calendar-view" class="pane">
        <div class="filter-wrapper">
            <button class="filter-pill active" data-id="all">全部顯示</button>
            <button class="filter-pill pill-internal" data-id="internal">內部處理</button>
            <button class="filter-pill pill-outsourced" data-id="outsourced">委外/採購</button>
            <button class="filter-pill pill-contract" data-id="contract">定期保養</button>
        </div>
        <div id='calendar' style="margin-top:10px;"></div>
    </div>
</div>

<script>
    const userRole = '<?= $userRole ?>';
    const userName = '<?= $userName ?>';
    let calendar;
    let allRepairs = [];
    let allContracts = [];
    let calendarEventsData = [];

    document.addEventListener('DOMContentLoaded', fetchData);

    async function fetchData() {
        try {
            const res = await fetch('/admin/public/index.php/api/facility/overview');
            const result = await res.json();
            if (result.status === 'success') {
                allRepairs = result.data.repairs || [];
                allContracts = result.data.contracts || [];
                applyListFilter();
                renderContracts(allContracts);
                buildCalendarEvents(result.data);
                initCalendar(); 
            }
        } catch (e) { console.error('載入失敗', e); }
    }

    // 控制自訂週數欄位的顯示或隱藏
    function toggleCustomWeeks(selectId, areaId) {
        const val = document.getElementById(selectId).value;
        document.getElementById(areaId).style.display = (val === 'custom') ? 'block' : 'none';
    }

    function toggleMobileRow(row) {
        if (window.innerWidth <= 768) row.classList.toggle('expanded');
    }

    // 1. 產生表格內容的函式 (加入本月醒目标示)
    function generateTableRows(data) {
        if (!data || data.length === 0) return '';

        return data.map(t => {
            const isInternal = (t.vendor_name === '內部維修' || !t.vendor_name);
            let badgeStyle = "background:#edf2f7; color:#4a5568;"; 
            if(t.status === 'processing') badgeStyle = "background:#ebf8ff; color:#2b6cb0;";
            if(t.status === 'closed') badgeStyle = "background:#f0fff4; color:#38a169;";
            if(t.status === 'archived') badgeStyle = "background:#e2e8f0; color:#718096; text-decoration: line-through;";
            
            const statusLabel = t.status === 'processing' ? '處理中' : (t.status === 'closed' ? '已結案' : (t.status === 'archived' ? '已封存' : '待處理'));
            const dateDisplay = t.start_date || (t.created_at || '').split(' ')[0];
            
            let actionHtml = '';
            if (t.status === 'closed' || t.status === 'archived') {
                actionHtml = `<span style="color:#999; font-size:12px;">任務結束</span>`;
            } else {
                actionHtml = `
                    <button class="btn btn-processed" onclick="event.stopPropagation(); openResolveModal('${t.ticket_no}')">已處理結案</button>
                    <button class="btn btn-further" onclick="event.stopPropagation(); addWorkLog('${t.ticket_no}')">推進進度</button>
                `;
            }

            let projectName = t.project_name;
            if (projectName.includes('[採購]')) projectName = projectName.replace('[採購]', '<span style="color:var(--warning-orange);">[採購]</span>');
            else if (projectName.includes('[行政]')) projectName = projectName.replace('[行政]', '<span style="color:var(--teal);">[行政]</span>');
            else if (projectName.includes('[修繕]')) projectName = projectName.replace('[修繕]', '<span style="color:var(--info-blue);">[修繕]</span>');

            let cycleBadge = '';
            if (t.remarks && t.remarks.includes('【週期設定】')) {
                const match = t.remarks.match(/固定(.*?)執行/);
                const cycleText = match ? match[1].trim() : '週期';
                cycleBadge = `<span class="badge" style="background:#e6fffa; color:#2c7a7b; border: 1px solid #b2f5ea; margin-left:8px; font-size:11px;">[ ${cycleText} ]</span>`;
            }

            // ====== 【核心新增】：本月任務特別標示 ======
            let thisMonthBadge = '';
            let rowStyle = '';
            if (t.status !== 'closed' && t.status !== 'archived' && dateDisplay) {
                const tDate = new Date(dateDisplay);
                const now = new Date();
                // 判斷是否為本月
                if (tDate.getFullYear() === now.getFullYear() && tDate.getMonth() === now.getMonth()) {
                    thisMonthBadge = `<span class="badge" style="background:#dd6b20; color:#fff; margin-left:8px; font-size:11px; letter-spacing: 1px;">本月需完成</span>`;
                    rowStyle = 'background-color: #fffaf0;'; // 淡淡的橘黃色背景
                }
            }

            return `
            <tr class="repair-row" style="${rowStyle}" onclick="toggleMobileRow(this)">
                <td data-label="項目名稱"><strong>${projectName}</strong>${cycleBadge}${thisMonthBadge}<span class="toggle-icon">▼</span></td>
                <td data-label="負責廠商">${t.vendor_name || '內部處理'}</td>
                <td data-label="目前狀態"><span class="badge" style="${badgeStyle}">${statusLabel}</span></td>
                <td data-label="預計日期">${dateDisplay}</td>
                <td data-label="管理操作">
                    ${actionHtml}
                    ${userRole === 'admin' ? `<button class="btn btn-outline" onclick="event.stopPropagation(); openEditModal('${t.ticket_no}')">深度編輯</button>` : ''}
                </td>
            </tr>`;
        }).join('');
    }

    // 2. 負責將資料分組排序的函式
    function buildGroupedTableHTML(tasks) {
        if (!tasks || tasks.length === 0) {
            return '<tr><td colspan="5" style="text-align:center; padding:30px; color:#a0aec0;">目前無符合條件的資料</td></tr>';
        }

        // 定義要分類的群組
        const groups = {
            '[修繕]': { title: '設備修繕', data: [] },
            '[行政]': { title: '行政庶務', data: [] },
            '[採購]': { title: '設備採購', data: [] },
            '[耗材]': { title: '消耗品', data: [] },
            '其他': { title: '其他未分類項目', data: [] }
        };

        // 將任務歸類到對應的群組中
        tasks.forEach(t => {
            let placed = false;
            for (let key in groups) {
                if (key !== '其他' && t.project_name.includes(key)) {
                    groups[key].data.push(t);
                    placed = true;
                    break;
                }
            }
            if (!placed) groups['其他'].data.push(t);
        });

        let html = '';
        for (let key in groups) {
            if (groups[key].data.length > 0) {
                // 【排序邏輯】：依據日期排序，越早的排在越上面 (Ascending)
                groups[key].data.sort((a, b) => {
                    const dateA = new Date(a.start_date || a.created_at || '9999-12-31').getTime();
                    const dateB = new Date(b.start_date || b.created_at || '9999-12-31').getTime();
                    return dateA - dateB;
                });

                // 加入群組的標題列
                html += `<tr style="background-color: #edf2f7;"><td colspan="5" style="font-weight: 700; color: var(--secondary-grey); padding: 8px 15px; border-bottom: 2px solid var(--border-color); font-size: 13px;">❖ ${groups[key].title} 區塊</td></tr>`;
                
                // 將排序好的資料轉成 HTML
                html += generateTableRows(groups[key].data);
            }
        }
        return html;
    }

    // 3. 主渲染函式 (分流一般任務與週期任務)
    function renderRepairs(data) {
        const periodicTasks = data.filter(t => t.remarks && t.remarks.includes('【週期設定】'));
        const normalTasks = data.filter(t => !(t.remarks && t.remarks.includes('【週期設定】')));

        // 使用新的群組渲染函式
        document.getElementById('repairList').innerHTML = buildGroupedTableHTML(normalTasks);
        if (document.getElementById('periodicList')) {
            document.getElementById('periodicList').innerHTML = buildGroupedTableHTML(periodicTasks);
        }
    }

    function renderContracts(data) {
        const tbody = document.getElementById('contractList');
        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:30px; color:#a0aec0;">目前無定期保養項目</td></tr>';
            return;
        }

        tbody.innerHTML = data.map(c => {
            const isOverdue = new Date(c.next_due_date) < new Date();
            const dateColor = isOverdue ? 'color:#c53030; font-weight:bold;' : 'color:var(--primary-navy);';
            const isExternal = c.category === 'external';

            return `
            <tr class="repair-row" onclick="toggleMobileRow(this)">
                <td data-label="任務名稱"><strong>${c.title}</strong><span class="toggle-icon">▼</span></td>
                <td data-label="執行週期">${c.frequency === 'weekly' ? '每週' : c.frequency === 'monthly' ? '每月' : c.frequency === 'quarterly' ? '每季' : '每年'}</td>
                <td data-label="下次執行日" style="${dateColor}">${c.next_due_date}</td>
                <td data-label="負責對象">${c.vendor_name || '內部同工'}</td>
                <td data-label="管理操作">
                    ${(userRole === 'admin' || !isExternal) ? `<button class="btn btn-processed" onclick="event.stopPropagation(); completeMaintenance(${c.id})">確認完工</button>` : `<span style="color:#a0aec0;">等待回報</span>`}
                    ${userRole === 'admin' ? `<button class="btn btn-outline" style="margin-left:5px;" onclick="event.stopPropagation(); openMaintenanceModal(${c.id})">設定</button>` : ''}
                </td>
            </tr>
            `;
        }).join('');
    }

    function applyListFilter() {
        const cat = document.getElementById('filterCategory').value;
        const vendor = document.getElementById('filterVendor').value;
        const status = document.getElementById('filterStatus').value;
        let filtered = allRepairs.filter(t => {
            // 【加上這一行】：如果不是管理員，就把包含 [行政] 的單據剔除
            if (userRole !== 'admin' && t.project_name.includes('[行政]')) return false;

            if (status === 'active' && t.status === 'archived') return false;
            if (cat !== 'all' && !t.project_name.includes(cat)) return false;
            const isInternal = (t.vendor_name === '內部維修' || !t.vendor_name);
            if (vendor === 'internal' && !isInternal) return false;
            if (vendor === 'outsourced' && isInternal) return false;
            return true;
        });
        renderRepairs(filtered);
    }

    function buildCalendarEvents(data) {
        calendarEventsData = [];
        data.repairs.forEach(t => {
            // 【加上這一行】：如果不是管理員，行事曆就不載入 [行政] 事件
            if (userRole !== 'admin' && t.project_name.includes('[行政]')) return;

            if (t.status === 'archived') return;
            const isInternal = (t.vendor_name === '內部維修' || !t.vendor_name);
            const date = t.start_date || (t.created_at || '').split(' ')[0];
            if (!date) return;
            calendarEventsData.push({
                title: t.project_name, start: date,
                color: t.status === 'closed' ? '#38a169' : (isInternal ? '#2b6cb0' : '#805ad5'),
                extendedProps: { isInternal: isInternal, type: 'repair', statusText: (t.status === 'closed' ? '已結案' : '處理中') }
            });
        });
        if(data.contracts) {
            data.contracts.forEach(c => {
                calendarEventsData.push({
                    title: "[定檢] " + c.title, start: c.next_due_date, color: '#dd6b20',
                    extendedProps: { type: 'contract' }
                });
            });
        }
    }

    function initCalendar() {
        if(calendar) calendar.destroy();
        calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
            initialView: 'dayGridMonth', 
            locale: 'zh-tw', 
            height: 'auto', 
            displayEventTime: false,
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: window.innerWidth < 768 ? 'dayGridMonth,listMonth' : 'dayGridMonth,timeGridWeek,listMonth'
            },
            buttonText: { today: '今日', month: '月曆', week: '週', listMonth: '清單' },
            events: calendarEventsData,
            eventClick: function(info) {
                const props = info.event.extendedProps;
                let msg = '【項目】：' + info.event.title + '\n【日期】：' + info.event.start.toLocaleDateString() + '\n';
                if(props.type === 'repair') { msg += '【狀態】：' + props.statusText; }
                alert(msg);
            }
        });
    }

    // 修復 v6 版行事曆篩選按鈕無效的問題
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
        calendar.removeAllEventSources(); 
        calendar.addEventSource(filteredEvents); 
    }

    function switchTab(event, paneId) {
        document.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.pane').forEach(p => p.classList.remove('active'));
        event.currentTarget.classList.add('active');
        document.getElementById(paneId).classList.add('active');
        if (paneId === 'calendar-view' && calendar) {
            setTimeout(() => { calendar.render(); calendar.updateSize(); }, 50);
        }
    }

    function openResolveModal(no) {
        const t = allRepairs.find(x => x.ticket_no === no);
        if(!t) return;
        document.getElementById('rTicketNo').value = t.ticket_no;
        document.getElementById('rDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('resolveModal').style.display = 'flex';
    }

    document.getElementById('resolveForm').onsubmit = async (e) => {
        e.preventDefault();
        const data = {
            ticket_no: document.getElementById('rTicketNo').value,
            resolve_date: document.getElementById('rDate').value,
            amount: document.getElementById('rAmount').value,
            note: document.getElementById('rNote').value,
            processed_by: userName
        };
        const res = await fetch('/admin/public/index.php/api/facility/resolve', {
            method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data)
        });
        if(res.ok) { alert('結案成功'); closeModal('resolveModal'); fetchData(); }
    };

    function openEditModal(no) {
        const t = allRepairs.find(x => x.ticket_no === no);
        if(!t) return;
        document.getElementById('eTicketNo').value = t.ticket_no;
        document.getElementById('eProjectName').value = t.project_name;
        document.getElementById('eRepairDate').value = t.start_date || '';
        document.getElementById('eAmount').value = t.amount || '';
        document.getElementById('editModal').style.display = 'flex';
    }

    document.getElementById('editDetailForm').onsubmit = async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('ticket_no', document.getElementById('eTicketNo').value);
        formData.append('amount', document.getElementById('eAmount').value);
        formData.append('repair_date', document.getElementById('eRepairDate').value);
        
        // 抓取廠商名稱
        const vendorSelect = document.getElementById('eVendorSelect') ? document.getElementById('eVendorSelect').value : '內部維修';
        const vendorName = (vendorSelect === 'manual') ? document.getElementById('eManualVendor').value : vendorSelect;
        formData.append('vendor_name', vendorName);

        // 抓取週期與自訂週數
        const freq = document.getElementById('eFrequency') ? document.getElementById('eFrequency').value : 'none';
        const cWeeks = document.getElementById('eCustomWeeks') ? document.getElementById('eCustomWeeks').value : '';
        formData.append('frequency', freq);
        formData.append('custom_weeks', cWeeks);

        const res = await fetch('/admin/public/index.php/api/facility/update_detail', { method:'POST', body:formData });
        if(res.ok) { alert('儲存成功'); closeModal('editModal'); fetchData(); }
    };

    // 打開發起需求彈窗
    function openRepairModal() { 
        document.getElementById('newRepairForm').reset();
        if(document.getElementById('mManualVendor')) {
            document.getElementById('mManualVendor').style.display = 'none';
        }
        document.getElementById('repairModal').style.display = 'flex'; 
    }

    // 送出發起需求表單
    document.getElementById('newRepairForm').onsubmit = async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        btn.disabled = true; btn.innerText = '處理中...';
        
        const category = document.getElementById('mCategory').value;
        const project = document.getElementById('mProjectName').value;
        const applicant = document.getElementById('mApplicant') ? document.getElementById('mApplicant').value : '<?= $userName ?>';
        const remarks = document.getElementById('mRemarks').value;
        
        const vendorSelect = document.getElementById('mVendorSelect') ? document.getElementById('mVendorSelect').value : '內部維修';
        const vendorName = (vendorSelect === 'manual') ? document.getElementById('mManualVendor').value : vendorSelect;

        // 取得週期設定資料
        const frequency = document.getElementById('mFrequency') ? document.getElementById('mFrequency').value : 'none';
        const customWeeks = document.getElementById('mCustomWeeks') ? document.getElementById('mCustomWeeks').value : null;

        try {
            const res = await fetch('/admin/public/index.php/api/public/repair/submit', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    location: category + ' ' + project,
                    description: remarks,
                    reporter: applicant,
                    manual_vendor: vendorName,
                    // 將週期資料加入 payload 傳送給後端
                    frequency: frequency,
                    custom_weeks: customWeeks
                })
            });

            const result = await res.json();
            if (res.ok && result.status === 'success') {
                alert('需求單已成功發起！');
                closeModal('repairModal');
                fetchData(); 
            } else {
                alert('發起失敗：' + (result.error || '伺服器錯誤'));
            }
        } catch(err) {
            alert('系統連線異常');
        }
        btn.disabled = false; btn.innerText = '確認發起';
    };

    function closeModal(id) { document.getElementById(id).style.display = 'none'; }
    function toggleManualInput(v, id) { document.getElementById(id).style.display = v === 'manual' ? 'block' : 'none'; }
    
    async function addWorkLog(no) {
        const log = prompt("請輸入進度說明：");
        if(!log) return;
        await fetch('/admin/public/index.php/api/facility/add_log', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ ticket_no: no, content: log, staff_name: userName })
        });
        fetchData();
    }
    
    async function deleteRepairTicket() {
        if(!confirm('警告：這將會永久刪除此項單據與所有紀錄，且無法復原！\n您確定要繼續嗎？')) return;
        const ticketNo = document.getElementById('eTicketNo').value;
        const res = await fetch('/admin/public/index.php/api/facility/delete', {
            method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ ticket_no: ticketNo })
        });
        if (res.ok) { alert('單據已永久刪除。'); closeModal('editModal'); fetchData(); }
    }

    async function archiveRepairTicket() {
        if(!confirm('確認將此單據封存嗎？封存後會從進行中清單隱藏。')) return;
        const ticketNo = document.getElementById('eTicketNo').value;
        try {
            const res = await fetch('/admin/public/index.php/api/facility/archive', {
                method: 'POST', 
                headers: {'Content-Type':'application/json'}, 
                body: JSON.stringify({ ticket_no: ticketNo })
            });
            if (res.ok) { 
                alert('單據已封存！'); 
                closeModal('editModal'); 
                fetchData(); 
            }
        } catch(e) { alert('系統連線異常'); }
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
        const res = await fetch('/admin/public/index.php/api/maintenance/save', {
            method: 'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data)
        });
        if(res.ok) { closeModal('maintenanceModal'); fetchData(); }
    };

    async function deleteMaintenance() {
        const id = document.getElementById('c_id').value;
        if(!confirm('確認要刪除此項定期保養排程嗎？')) return;
        const res = await fetch('/admin/public/index.php/api/maintenance/delete', {
            method: 'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id: id })
        });
        if(res.ok) { closeModal('maintenanceModal'); fetchData(); }
    }

    async function completeMaintenance(id) {
        if(!confirm('確認此保養工作已按表完成嗎？系統將自動計算下一個週期日期。')) return;
        const res = await fetch('/admin/public/index.php/api/maintenance/complete', {
            method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id: id, staff_name: userName })
        });
        if(res.ok) { alert('紀錄成功！已更新下次執行日。'); fetchData(); }
    }

    // 綁定行事曆篩選按鈕事件
    document.querySelectorAll('.filter-pill').forEach(pill => {
        pill.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const btnAll = document.querySelector('.filter-pill[data-id="all"]');
            if (id === 'all') { 
                document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active')); 
                this.classList.add('active'); 
            } else { 
                btnAll.classList.remove('active'); 
                this.classList.toggle('active'); 
                if (!document.querySelector('.filter-pill:not([data-id="all"]).active')) { btnAll.classList.add('active'); } 
            }
            applyCalendarFilter();
        });
    });
</script>
</body>
</html>