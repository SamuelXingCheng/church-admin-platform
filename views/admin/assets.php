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
    <title>資產與消耗品管理清冊</title>
    <style>
        /* 商務風格設定 */
        :root { --primary-navy: #1a202c; --accent-blue: #2c5282; --secondary-grey: #4a5568; --light-bg: #f7fafc; --border-color: #e2e8f0; --success-green: #38a169; --warning-orange: #dd6b20;}
        body { font-family: "Inter", "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: var(--light-bg); margin: 0; padding: 20px; color: #2d3748; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 2px solid var(--primary-navy); padding-bottom: 15px; flex-wrap: wrap; gap: 10px; }
        h1 { font-size: 22px; color: var(--primary-navy); margin: 0; font-weight: 700; }
        .admin-only { display: <?= $userRole === 'admin' ? 'inline-block' : 'none !important' ?>; }
        .btn { padding: 8px 16px; border-radius: 4px; font-weight: 600; font-size: 13px; cursor: pointer; border: 1px solid transparent; text-decoration: none; display: inline-block; transition: all 0.2s; }
        .btn-primary { background: var(--accent-blue); color: #fff; border-color: var(--accent-blue); }
        .btn-primary:hover { background: #2a4365; }
        .btn-outline { background: transparent; color: var(--primary-navy); border-color: var(--primary-navy); }
        .btn-outline:hover { background: #edf2f7; }
        .btn-danger { background: transparent; color: #c53030; border-color: #feb2b2; }
        .tabs { display: flex; gap: 5px; margin-bottom: -1px; overflow-x: auto; white-space: nowrap; }
        .tab-item { padding: 12px 20px; background: #edf2f7; border: 1px solid var(--border-color); border-bottom: none; border-radius: 6px 6px 0 0; cursor: pointer; font-weight: 600; font-size: 14px; color: var(--secondary-grey); }
        .tab-item.active { background: #fff; color: var(--accent-blue); border-top: 3px solid var(--accent-blue); padding-bottom: 13px; }
        .tab-content { background: #fff; border: 1px solid var(--border-color); border-radius: 0 6px 6px 6px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); min-height: 400px; }
        .pane { display: none; }
        .pane.active { display: block; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px; }
        .search-box { padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 4px; width: 250px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-color); font-size: 14px; vertical-align: middle; }
        th { background: #f8fafc; color: var(--secondary-grey); font-weight: 600; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .status-normal { background: #f0fff4; color: #2f855a; border: 1px solid #c6f6d5; }
        .status-warning { background: #fffaf0; color: #c05621; border: 1px solid #feebc8; }
        .status-error { background: #fff5f5; color: #c53030; border: 1px solid #fed7d7; }
        
        /* 彈窗樣式 */
        .modal { display:none; position:fixed; z-index:1000; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; padding: 15px; box-sizing: border-box; }
        .modal-content { background:#fff; padding:25px; border-radius:8px; width:100%; max-width:450px; position: relative; }
        .modal-header { font-size: 18px; font-weight:bold; margin-bottom:15px; color: var(--primary-navy); border-bottom: 1px solid #eee; padding-bottom: 10px; display: flex; justify-content: space-between; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 14px; color: var(--secondary-grey); }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        .form-row { display: flex; gap: 10px; }

        /* === 手機版深度優化 === */
        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: stretch; border-bottom: none; gap: 15px; }
            .header > div { display: flex; flex-direction: column; width: 100%; gap: 10px; }
            .header > div .btn { width: 100%; text-align: center; box-sizing: border-box; padding: 12px; margin: 0; }
            .header > div span { text-align: center; display: block; }

            .toolbar { flex-direction: column; align-items: stretch; gap: 10px; }
            .toolbar > div { display: flex; flex-direction: column; gap: 10px; width: 100%; }
            .search-box, .toolbar .btn { width: 100%; box-sizing: border-box; padding: 12px; margin: 0; font-size: 16px; }

            table, thead, tbody, th, td, tr { display: block; }
            thead tr { display: none; }
            tr { margin-bottom: 15px; border: 1px solid var(--border-color); border-radius: 8px; padding: 0; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.04); }
            td { text-align: right; padding: 12px 15px; padding-left: 40%; position: relative; border-bottom: 1px dashed #edf2f7; font-size: 13px; }
            td::before { content: attr(data-label); position: absolute; left: 15px; font-weight: 600; color: #718096; }
            td:first-child { text-align: left; padding: 15px; background: #f8fafc; font-size: 15px; font-weight: 700; border-bottom: 1px solid var(--border-color); border-radius: 8px 8px 0 0; }
            td:first-child::before { display: none; }

            /* 獨立優化操作區塊為大按鈕 */
            td[data-label="操作"], td[data-label="操作 (異動)"] { padding-left: 15px !important; text-align: left !important; background: #fcfcfc; border-radius: 0 0 8px 8px; }
            td[data-label="操作"]::before, td[data-label="操作 (異動)"]::before { position: relative !important; left: 0 !important; display: block; margin-bottom: 10px; color: var(--primary-navy); }
            td[data-label="操作"] .btn, td[data-label="操作 (異動)"] .btn { display: block; width: 100%; margin-bottom: 8px; padding: 12px; font-size: 14px; text-align: center; box-sizing: border-box; }
            td[data-label="操作"] .btn:last-child, td[data-label="操作 (異動)"] .btn:last-child { margin-bottom: 0; }

            .form-row { flex-direction: column; gap: 0; }
        }
    </style>
</head>
<body>

<div class="modal" id="newAssetModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>新增固定資產</span>
            <button onclick="closeModal('newAssetModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="newAssetForm">
            <div class="form-group">
                <label>設備名稱</label>
                <input type="text" id="aName" required placeholder="例如：大會所冷氣 (左前)">
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:1;">
                    <label>所在位置</label>
                    <input type="text" id="aLocation" placeholder="例如：4樓大會所" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>安裝年份</label>
                    <input type="number" id="aYear" placeholder="例如：2020" required>
                </div>
            </div>
            <div class="form-group">
                <label>廠牌與型號</label>
                <input type="text" id="aModel" placeholder="例如：日立 HITACHI / RAS-40HK1">
            </div>
            <div class="form-group">
                <label>原安裝廠商資訊 (選填)</label>
                <input type="text" id="aVendor" placeholder="例如：XX空調行 04-22334455">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:10px;">確認建檔</button>
        </form>
    </div>
</div>

<div class="modal" id="stockModal">
    <div class="modal-content">
        <div class="modal-header">
            <span id="stockModalTitle">庫存異動</span>
            <button onclick="closeModal('stockModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="stockForm">
            <input type="hidden" id="cId">
            <input type="hidden" id="cAction"> 
            <div class="form-group">
                <label>品項名稱</label>
                <input type="text" id="cName" readonly style="background:#f8fafc; color:#718096; font-weight:bold;">
            </div>
            <div class="form-group">
                <label id="cQtyLabel">數量</label>
                <input type="number" id="cQty" min="1" required placeholder="請輸入數量...">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:10px;" id="cSubmitBtn">確認送出</button>
        </form>
    </div>
</div>

<div class="modal" id="newConsumableModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>新增消耗品建檔</span>
            <button onclick="closeModal('newConsumableModal')" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <form id="newConsumableForm">
            <div class="form-group">
                <label>耗材名稱</label>
                <input type="text" id="nName" required placeholder="例如：T5 日光燈管 (白光)">
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2;">
                    <label>初期庫存數量</label>
                    <input type="number" id="nQty" min="0" value="0" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>單位</label>
                    <input type="text" id="nUnit" value="個" required>
                </div>
            </div>
            <div class="form-group">
                <label>安全庫存預警值</label>
                <input type="number" id="nMin" min="0" value="5" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:10px;">確認建檔</button>
        </form>
    </div>
</div>

<div class="header">
    <h1>大樓資產與消耗品清冊</h1>
    <div style="display: flex; gap: 10px; align-items: center;">
        <span style="font-size: 14px; font-weight: bold; color: var(--accent-blue);">管理員：<?= $userName ?></span>
        <a href="/admin/public/index.php/dashboard" class="btn btn-outline">[ 回總部 ]</a>
        <a href="/admin/public/index.php/logout" class="btn btn-danger">[ 登出 ]</a>
    </div>
</div>

<div class="tabs">
    <div class="tab-item" onclick="switchTab(event, 'assets-view')">固定產業清冊</div>
    <div class="tab-item active" onclick="switchTab(event, 'consumables-view')">消耗品庫存</div>
</div>

<div class="tab-content">
    
    <div id="assets-view" class="pane">
        <div class="toolbar">
            <input type="text" class="search-box" id="assetSearch" placeholder="搜尋設備名稱、型號或位置..." onkeyup="filterAssets()">
            <button class="btn btn-primary admin-only" onclick="document.getElementById('newAssetModal').style.display='flex'">+ 新增固定資產</button>
        </div>
        <table>
            <thead><tr><th>設備名稱</th><th>所在位置</th><th>廠牌/型號</th><th>安裝年份</th><th>目前狀態</th><th>操作</th></tr></thead>
            <tbody id="assetsList">
                <tr><td colspan="6" style="text-align:center;">載入中...</td></tr>
            </tbody>
        </table>
    </div>

    <div id="consumables-view" class="pane active">
        <div class="toolbar">
            <input type="text" class="search-box" id="consumableSearch" placeholder="搜尋耗材名稱..." onkeyup="filterConsumables()">
            <div>
                <button class="btn btn-primary admin-only" onclick="openNewConsumableModal()">+ 耗材進貨/建檔</button>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>耗材名稱</th>
                    <th>目前庫存</th>
                    <th>安全預警值</th>
                    <th>上次進貨日</th>
                    <th>狀態</th>
                    <th>操作 (異動)</th>
                </tr>
            </thead>
            <tbody id="consumablesList">
                <tr><td colspan="6" style="text-align:center;">載入中...</td></tr>
            </tbody>
        </table>
    </div>

</div>

<script>
    let allConsumables = [];
    let allAssets = [];

    document.addEventListener('DOMContentLoaded', function() {
        fetchConsumables();
        fetchAssets();
    });

    function switchTab(event, paneId) {
        document.querySelectorAll('.tab-item').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.pane').forEach(pane => pane.classList.remove('active'));
        event.currentTarget.classList.add('active');
        document.getElementById(paneId).classList.add('active');
    }

    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    // ================== 固定資產管理邏輯 ==================

    async function fetchAssets() {
        try {
            const response = await fetch('/admin/public/index.php/api/assets/building');
            const result = await response.json();
            if(result.status === 'success') {
                allAssets = result.data;
                renderAssets(allAssets);
            }
        } catch(e) { console.error('載入失敗', e); }
    }

    function renderAssets(data) {
        const tbody = document.getElementById('assetsList');
        if(data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#718096;">目前無任何資產資料，請點擊右上角新增。</td></tr>';
            return;
        }

        tbody.innerHTML = data.map(item => {
            return `
            <tr>
                <td data-label="設備名稱"><strong>${item.asset_name}</strong></td>
                <td data-label="所在位置">${item.location}</td>
                <td data-label="廠牌/型號">${item.model_no || '未登錄'}</td>
                <td data-label="安裝年份">${item.install_year}年</td>
                <td data-label="狀態"><span class="status-badge status-normal">登錄中</span></td>
                <td data-label="操作">
                    <button class="btn btn-danger" style="padding: 4px 8px; font-size:12px;" onclick="deleteAsset(${item.id})">刪除</button>
                </td>
            </tr>
            `;
        }).join('');
    }

    function filterAssets() {
        const keyword = document.getElementById('assetSearch').value.toLowerCase();
        const filtered = allAssets.filter(a => 
            a.asset_name.toLowerCase().includes(keyword) || 
            a.location.toLowerCase().includes(keyword) || 
            (a.model_no && a.model_no.toLowerCase().includes(keyword))
        );
        renderAssets(filtered);
    }

    document.getElementById('newAssetForm').onsubmit = async (e) => {
        e.preventDefault();
        const data = {
            asset_name: document.getElementById('aName').value,
            location: document.getElementById('aLocation').value,
            model_no: document.getElementById('aModel').value,
            install_year: document.getElementById('aYear').value,
            vendor_info: document.getElementById('aVendor').value
        };

        try {
            const res = await fetch('/admin/public/index.php/api/assets/building/create', {
                method: 'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if(result.status === 'success') {
                closeModal('newAssetModal');
                fetchAssets(); 
            } else { alert('建檔失敗：' + result.error); }
        } catch(err) { alert('連線異常'); }
    };

    async function deleteAsset(id) {
        if(!confirm('確認要刪除此項資產嗎？此動作無法復原。')) return;
        try {
            const res = await fetch('/admin/public/index.php/api/assets/building/delete', {
                method: 'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({ id: id })
            });
            const result = await res.json();
            if(result.status === 'success') { fetchAssets(); }
        } catch(err) { alert('連線異常'); }
    }

    // ================== 消耗品管理邏輯 ==================

    async function fetchConsumables() {
        try {
            const response = await fetch('/admin/public/index.php/api/assets/consumables');
            const result = await response.json();
            if(result.status === 'success') {
                allConsumables = result.data;
                renderConsumables(allConsumables);
            }
        } catch(e) { console.error('載入失敗', e); }
    }

    function renderConsumables(data) {
        const tbody = document.getElementById('consumablesList');
        if(data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#718096;">目前無任何消耗品資料，請點擊右上角建檔。</td></tr>';
            return;
        }

        tbody.innerHTML = data.map(item => {
            const isLowStock = item.stock_quantity <= item.min_threshold;
            const stockColor = isLowStock ? 'color:#c53030;' : 'color:#2d3748;';
            const statusBadge = isLowStock 
                ? '<span class="status-badge status-error">庫存不足 / 需叫貨</span>' 
                : '<span class="status-badge status-normal">庫存充足</span>';

            return `
            <tr>
                <td data-label="耗材名稱"><strong>${item.item_name}</strong></td>
                <td data-label="目前庫存" style="font-weight:bold; font-size:16px; ${stockColor}">${item.stock_quantity} ${item.unit}</td>
                <td data-label="安全預警值">${item.min_threshold} ${item.unit}</td>
                <td data-label="上次進貨日">${item.last_restock_date || '無紀錄'}</td>
                <td data-label="狀態">${statusBadge}</td>
                <td data-label="操作">
                    <button class="btn btn-outline" style="padding: 4px 8px; font-size:12px; margin-right:5px;" onclick="openStockModal(${item.id}, 'add', '${item.item_name}', '${item.unit}')">進貨</button>
                    <button class="btn btn-primary" style="padding: 4px 8px; font-size:12px; background:#4a5568; border:none;" onclick="openStockModal(${item.id}, 'deduct', '${item.item_name}', '${item.unit}')">領用</button>
                </td>
            </tr>
            `;
        }).join('');
    }

    function filterConsumables() {
        const keyword = document.getElementById('consumableSearch').value.toLowerCase();
        const filtered = allConsumables.filter(c => c.item_name.toLowerCase().includes(keyword));
        renderConsumables(filtered);
    }

    function openStockModal(id, action, name, unit) {
        document.getElementById('cId').value = id;
        document.getElementById('cAction').value = action;
        document.getElementById('cName').value = name;
        document.getElementById('cQty').value = '';
        
        const titleEl = document.getElementById('stockModalTitle');
        const labelEl = document.getElementById('cQtyLabel');
        const btnEl = document.getElementById('cSubmitBtn');

        if(action === 'add') {
            titleEl.innerHTML = '登記進貨 (增加庫存)';
            labelEl.innerHTML = `進貨數量 (${unit})`;
            btnEl.innerHTML = '確認進貨';
            btnEl.style.background = 'var(--success-green)';
        } else {
            titleEl.innerHTML = '登記領用 (扣除庫存)';
            labelEl.innerHTML = `領用數量 (${unit})`;
            btnEl.innerHTML = '確認領用扣除';
            btnEl.style.background = '#4a5568';
        }
        document.getElementById('stockModal').style.display = 'flex';
    }

    document.getElementById('stockForm').onsubmit = async (e) => {
        e.preventDefault();
        const id = document.getElementById('cId').value;
        const action = document.getElementById('cAction').value;
        const amount = document.getElementById('cQty').value;

        try {
            const res = await fetch('/admin/public/index.php/api/assets/consumables/update', {
                method: 'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({ id: id, action: action, amount: amount })
            });
            const result = await res.json();
            if(result.status === 'success') {
                closeModal('stockModal');
                fetchConsumables(); 
            } else { alert('更新失敗：' + result.error); }
        } catch(err) { alert('連線異常'); }
    };

    function openNewConsumableModal() {
        document.getElementById('newConsumableForm').reset();
        document.getElementById('newConsumableModal').style.display = 'flex';
    }

    document.getElementById('newConsumableForm').onsubmit = async (e) => {
        e.preventDefault();
        const data = {
            item_name: document.getElementById('nName').value,
            stock_quantity: document.getElementById('nQty').value,
            unit: document.getElementById('nUnit').value,
            min_threshold: document.getElementById('nMin').value
        };

        try {
            const res = await fetch('/admin/public/index.php/api/assets/consumables/create', {
                method: 'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if(result.status === 'success') {
                closeModal('newConsumableModal');
                fetchConsumables(); 
            } else { alert('建檔失敗：' + result.error); }
        } catch(err) { alert('連線異常'); }
    };
</script>

</body>
</html>