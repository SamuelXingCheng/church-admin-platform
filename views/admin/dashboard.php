<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$userRole = $_SESSION['user_role'] ?? 'staff';
$userName = $_SESSION['user_name'] ?? '同工';

$today = date('Y-m-d');
$weekdays = ['日', '一', '二', '三', '四', '五', '六'];
$weekday = $weekdays[date('w')];

// --- SSO 自動登入加密邏輯 (已修正) ---
$secret = 'church_sso_secret_888'; 
$b64User = base64_encode($userName); 
$timestamp = time(); 
$ssoSign = hash_hmac('sha256', $b64User . '|' . $timestamp, $secret);
$ssoUrl = "https://churchintaichung.org/booking/sso.php?u=" . urlencode($b64User) . "&t=" . $timestamp . "&s=" . $ssoSign;
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>總執事室管理系統</title>
    <style>
        :root { 
            --primary-navy: #1a202c; 
            --accent-blue: #2c5282; 
            --border-color: #e2e8f0;
            --bg-body: #f7fafc;
            --text-dark: #2d3748;
            --text-muted: #4a5568;
        }
        body { 
            font-family: "Inter", "Segoe UI", "Microsoft JhengHei", sans-serif; 
            background-color: var(--bg-body); 
            margin: 0; padding: 0; color: var(--text-dark); 
            line-height: 1.6;
        }
        
        /* 導覽列 */
        .nav-bar { 
            background: #fff; border-bottom: 1px solid var(--border-color); 
            padding: 0 40px; height: 64px;
            display: flex; justify-content: space-between; align-items: center; 
            position: sticky; top: 0; z-index: 100; 
        }
        .nav-brand { font-size: 18px; font-weight: 700; color: var(--primary-navy); letter-spacing: 0.5px; }
        .nav-user { display: flex; align-items: center; gap: 20px; font-size: 14px; }
        .btn-logout { 
            color: #c53030; text-decoration: none; font-weight: 600; 
            padding: 5px 12px; border: 1px solid #feb2b2; border-radius: 4px; 
            transition: all 0.2s;
        }
        .btn-logout:hover { background: #fff5f5; }

        /* 內容區 */
        .main-container { max-width: 1200px; margin: 60px auto; padding: 0 40px; }
        
        .page-header { margin-bottom: 40px; border-left: 4px solid var(--accent-blue); padding-left: 20px; }
        .page-title { font-size: 24px; font-weight: 700; margin: 0; color: var(--primary-navy); }
        .page-info { font-size: 14px; color: var(--text-muted); margin-top: 5px; }

        /* 卡片網格 */
        .card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; }
        
        .card { 
            background: #fff; border: 1px solid var(--border-color); border-radius: 4px; 
            padding: 30px; text-decoration: none; color: inherit; 
            display: flex; flex-direction: column; transition: all 0.3s;
            border-top: 4px solid var(--accent-blue);
        }
        .card:hover { box-shadow: 0 10px 25px rgba(0,0,0,0.08); transform: translateY(-3px); border-color: var(--accent-blue); }
        
        .card-category { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .card-title { font-size: 20px; font-weight: 700; margin: 0 0 10px 0; color: var(--primary-navy); }
        .card-desc { font-size: 14px; color: var(--text-muted); margin-bottom: 25px; min-height: 42px; }
        
        .card-footer { 
            display: flex; justify-content: space-between; align-items: center; 
            padding-top: 20px; border-top: 1px solid var(--border-color); margin-top: auto;
        }
        .enter-link { font-size: 13px; font-weight: 600; color: var(--accent-blue); }
        .status-tag { font-size: 12px; padding: 4px 10px; background: #f7fafc; border-radius: 2px; color: var(--text-muted); border: 1px solid var(--border-color); font-weight: 600; }
        .status-active { color: #2f855a; background: #f0fff4; border-color: #c6f6d5; }
        .status-alert { color: #c53030; background: #fff5f5; border-color: #fed7d7; }

        /* 卡片頂部邊框色 */
        .card-bus { border-top-color: #2b6cb0; }
        .card-facility { border-top-color: #38a169; }
        .card-booking { border-top-color: #319795; }

        @media (max-width: 768px) {
            .nav-bar { padding: 0 20px; height: auto; padding-top: 15px; padding-bottom: 15px; flex-direction: column; gap: 10px; text-align: center; }
            .main-container { margin: 30px auto; padding: 0 20px; }
            .card-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<nav class="nav-bar">
    <div class="nav-brand">台中市召會 總執事室管理系統</div>
    <div class="nav-user">
        <span>使用者：<?= $userName ?> / 權限：<?= $userRole === 'admin' ? '管理者' : '一般使用者' ?></span>
        <a href="/admin/public/index.php/logout" class="btn-logout">登出系統</a>
    </div>
</nav>

<div class="main-container">
    <header class="page-header">
        <h1 class="page-title">各系統管理選單</h1>
        <p class="page-info">日期：<?= $today ?> (星期<?= $weekday ?>) | 系統狀態：正常運行</p>
    </header>

    <div class="card-grid">
        
        <a href="/admin/public/index.php/tickets" class="card card-bus">
            <span class="card-category">Fleet Operations</span>
            <h2 class="card-title">遊覽車預約管理</h2>
            <p class="card-desc">管理遊覽車派車任務、調度排程與簽核流程追蹤。</p>
            <div class="card-footer">
                <span class="enter-link">進入模組 ➔</span>
                <span class="status-tag status-active">ACTIVE</span>
            </div>
        </a>

        <a href="/admin/public/index.php/facility" class="card card-facility">
            <span class="card-category">Maintenance & Procurement</span>
            <h2 class="card-title">修繕採購管理系統</h2>
            <p class="card-desc">監控大樓修繕進度、採購申請、定期保養與維修日誌。</p>
            <div class="card-footer">
                <span class="enter-link">進入模組 ➔</span>
                <span id="facility-count" class="status-tag">ACTIVE</span>
            </div>
        </a>

        <a href="/admin/public/index.php/assets" class="card card-booking" style="border-top-color: #4a5568;">
            <span class="card-category">Asset Inventory</span>
            <h2 class="card-title">資產與消耗品管理</h2>
            <p class="card-desc">列管冷氣、飲水機等固定產業清冊，以及日常消耗品庫存紀錄。</p>
            <div class="card-footer">
                <span class="enter-link">進入管理 ➔</span>
                <span class="status-tag">庫存監控中</span>
            </div>
        </a>
    </div>

        <a href="<?= $ssoUrl ?>" target="_blank" class="card card-booking">
            <span class="card-category">Space Allocation</span>
            <h2 class="card-title">場地預約系統</h2>
            <p class="card-desc">各會所與大樓空間、會議室之借用登記與時段管理。</p>
            <div class="card-footer">
                <span class="enter-link">開啟外部系統 ↗</span>
                <span class="status-tag status-active" style="background:#e6fffa; color:#234e52; border-color:#b2f5ea;">免密碼自動登入</span>
            </div>
        </a>

    </div>
</div>

<script>
    // 即時讀取修繕系統待辦數量
    document.addEventListener('DOMContentLoaded', async () => {
        try {
            const res = await fetch('/admin/public/index.php/api/facility/overview');
            const result = await res.json();
            if (result.status === 'success') {
                const pendingCount = result.data.repairs.filter(t => t.status !== 'closed').length;
                const statusTag = document.getElementById('facility-count');
                if (pendingCount > 0) {
                    statusTag.innerText = pendingCount + ' 筆待處理項目';
                    statusTag.className = 'status-tag status-alert';
                } else {
                    statusTag.innerText = '所有任務已完成';
                    statusTag.className = 'status-tag status-active';
                }
            }
        } catch (error) {
            document.getElementById('facility-count').innerText = 'ACTIVE';
        }
    });
</script>

</body>
</html>