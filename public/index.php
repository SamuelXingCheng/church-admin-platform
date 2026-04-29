<?php
/**
 * Church Admin Platform - Front Controller
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BASE_PATH', dirname(__DIR__));

try {
    session_start(); // 啟動 Session 機制

    require_once BASE_PATH . '/app/Services/EnvLoader.php';
    EnvLoader::load(BASE_PATH . '/.env');
    require_once BASE_PATH . '/config/database.php';

    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $basePath = '/admin/public'; 
    $route = str_replace($basePath, '', $requestUri);
    $route = str_replace('/index.php', '', $route);
    if ($route === '' || $route === '/') { $route = '/'; }

    // --- 登入驗證 API 邏輯 ---
    if ($route === '/api/login') {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$input['username'] ?? '']);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($input['password'] ?? '', $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            echo json_encode(['status' => 'success']);
        } else {
            http_response_code(401); echo json_encode(['error' => '登入失敗']);
        }
        exit;
    }

    if ($route === '/logout') {
        session_destroy();
        header('Location: /admin/public/index.php/login');
        exit;
    }

    // --- 全域權限防護牆 ---
    // 定義不需要登入也能看的公開路由
    $publicRoutes = ['/login', '/api/login', '/public/repair', '/api/public/repair/submit', '/vendor', '/api/vendor/list', '/api/vendor/update_driver', '/approve', '/api/approval/get', '/api/approval/sign'];
    
    // 如果路徑不在公開名單內，且沒有 $_SESSION['user_id']，強制跳轉登入頁
    if (!in_array($route, $publicRoutes) && empty($_SESSION['user_id'])) {
        header('Location: /admin/public/index.php/login');
        exit;
    }

    switch ($route) {
        case '/login':
            require_once BASE_PATH . '/views/login.php'; break;

        // --- 實體網頁：廠商群組派車回填入口 ---
        case '/vendor': 
            require_once BASE_PATH . '/views/vendor_portal.php';
            break;

        case '/admin/requesters':
            require_once BASE_PATH . '/views/admin/requesters.php'; break;

        // --- 實體網頁：工單群組管理 ---
        case '/admin/ticket_groups':
            require_once BASE_PATH . '/views/admin/ticket_groups.php';
            break;

        // 軌道 A: API - 第一階段解析
        case '/api/ticket/parse':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            $controller = new TicketController();
            $controller->parseOnly();
            break;

        // 軌道 A: API - 第二階段確認建單
        case '/api/ticket/create':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            $controller = new TicketController();
            $controller->confirmCreate();
            break;

        // 軌道 A: 前端 - 管理員調度控制台
        case '/admin/dispatch':
            require_once BASE_PATH . '/views/admin/dispatch.php';
            break;
        
        // 軌道 A: API - 獲取歷史工單列表
        case '/api/tickets/list':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            $controller = new TicketController();
            $controller->list();
            break;
        
        // --- 遊覽車系統入口 ---
        case '/tickets':
        case '/admin/tickets': // 增加相容路徑
            require_once BASE_PATH . '/views/admin/tickets.php';
            break;

        // 軌道 A: API - 獲取單一工單與更新狀態
        case '/api/tickets/get':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->get();
            break;
        
        case '/api/dispatch_groups/create':
            require_once BASE_PATH . '/app/Controllers/DispatchGroupController.php';
            (new DispatchGroupController())->create();
            break;
        case '/api/dispatch_groups/list':
            require_once BASE_PATH . '/app/Controllers/DispatchGroupController.php';
            (new DispatchGroupController())->list();
            break;
        case '/api/dispatch_groups/add_tickets':
            require_once BASE_PATH . '/app/Controllers/DispatchGroupController.php';
            (new DispatchGroupController())->addTickets();
            break;
        case '/api/dispatch_groups/get_by_token':
            require_once BASE_PATH . '/app/Controllers/DispatchGroupController.php';
            (new DispatchGroupController())->getByToken();
            break;
        case '/api/dispatch_groups/update_driver':
            require_once BASE_PATH . '/app/Controllers/DispatchGroupController.php';
            (new DispatchGroupController())->updateDriver();
            break;

        case '/api/tickets/update':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->update();
            break;

        // 軌道 A: 前端 - 單一工單管理詳情頁
        case '/admin/tickets/detail':
            require_once BASE_PATH . '/views/admin/ticket_detail.php';
            break;

        case '/api/quotes/submit_manual':
            require_once BASE_PATH . '/app/Controllers/QuoteController.php';
            (new QuoteController())->submitManual();
            break;

        case '/api/tickets/update_itinerary':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->updateItinerary();
            break;

        case '/api/tickets/update_basic':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->updateBasic();
            break;
        
        case '/api/tickets/projects':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->getProjects();
            break;
        
        // API - 刪除工單
        case '/api/tickets/delete':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->delete();
            break;

        // API - 提交報價與生成 Token
        case '/api/quotes/submit':
            require_once BASE_PATH . '/app/Controllers/QuoteController.php';
            (new QuoteController())->submit();
            break;

        // 實體網頁：VIP 申請人專屬入口
        case '/requester':
            require_once BASE_PATH . '/views/requester_portal.php';
            break;

        case '/api/requesters/list':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->getApplicants(); break;

        // API：申請人相關操作
        case '/api/requester/generate_link':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->generateRequesterLink();
            break;
        case '/api/requester/list':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->getRequesterTickets();
            break;
        case '/api/requester/create':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->createFromRequester();
            break;

        // 前端 - 免登入簽核頁面
        case '/approve':
            require_once BASE_PATH . '/views/admin/approval.php';
            break;
        
        case '/api/quotes/list_by_ticket':
            require_once BASE_PATH . '/app/Controllers/QuoteController.php';
            (new QuoteController())->listByTicket();
            break;
        
        // 軌道 C/D 共通: API - 簽核讀取與送出
        case '/api/approval/get':
            require_once BASE_PATH . '/app/Controllers/ApprovalController.php';
            (new ApprovalController())->get();
            break;

        case '/api/approval/sign':
            require_once BASE_PATH . '/app/Controllers/ApprovalController.php';
            (new ApprovalController())->sign();
            break;

        // 軌道 C/D 共通: API - 報價單 AI 視覺解析
        case '/api/quotes/parse':
            require_once BASE_PATH . '/app/Controllers/QuoteController.php';
            (new QuoteController())->parseAi();
            break;

        // 軌道 B: 前端修繕表單頁面
        case '/repair/apply':
            require_once BASE_PATH . '/views/forms/repair.php';
            break;

        // 軌道 B: 後端接收修繕表單
        case '/api/repair/submit':
            require_once BASE_PATH . '/app/Controllers/RepairController.php';
            $controller = new RepairController();
            $controller->submit();
            break;

        // --- 大樓修繕系統入口 ---
        case '/facility':
        case '/admin/facility': // 增加相容路徑，解決您的報錯
            require_once BASE_PATH . '/views/admin/facility.php';
            break;
        // --- 資產與消耗品管理頁面 ---
        case '/assets':
        case '/admin/assets': // 增加相容路徑
            require_once BASE_PATH . '/views/admin/assets.php';
            break;

        // --- 資產與消耗品 API ---
        case '/api/assets/consumables':
            require_once BASE_PATH . '/app/Controllers/AssetController.php';
            (new AssetController())->getConsumables(); break;
        case '/api/assets/consumables/update':
            require_once BASE_PATH . '/app/Controllers/AssetController.php';
            (new AssetController())->updateStock(); break;
        case '/api/assets/consumables/create':
            require_once BASE_PATH . '/app/Controllers/AssetController.php';
            (new AssetController())->createConsumable(); break;

        // --- 固定資產 API ---
        case '/api/assets/building':
            require_once BASE_PATH . '/app/Controllers/AssetController.php';
            (new AssetController())->getAssets(); break;
        case '/api/assets/building/create':
            require_once BASE_PATH . '/app/Controllers/AssetController.php';
            (new AssetController())->createAsset(); break;
        case '/api/assets/building/delete':
            require_once BASE_PATH . '/app/Controllers/AssetController.php';
            (new AssetController())->deleteAsset(); break;
        
        // --- 定期保養 API ---
        case '/api/maintenance/save':
            require_once BASE_PATH . '/app/Controllers/MaintenanceController.php';
            (new MaintenanceController())->save(); break;
        case '/api/maintenance/delete':
            require_once BASE_PATH . '/app/Controllers/MaintenanceController.php';
            (new MaintenanceController())->delete(); break;
        case '/api/maintenance/complete':
            require_once BASE_PATH . '/app/Controllers/MaintenanceController.php';
            (new MaintenanceController())->complete(); break;

        case '/public/repair':
            require_once BASE_PATH . '/views/public_repair.php'; break;

        // --- 軌道 C & D：大樓營運 API 接口 ---
        case '/api/facility/overview':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->getFacilityOverview(); break;
        case '/api/public/repair/submit':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->submitPublicRepair(); break;
        case '/api/facility/add_log':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->addWorkLog(); break;
        
        // --- 深度編輯與簽核 API ---
        case '/api/facility/update_detail':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->updateFacilityDetail(); break;
        case '/api/facility/upload_quote':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->uploadFacilityQuote(); break;
        // 【新增】：結案專用 API
        case '/api/facility/resolve':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->resolveFacilityRepair(); break;
        
        // 【新增】：封存與刪除 API
        case '/api/facility/archive':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->archiveFacilityTicket(); break;
            
        case '/api/facility/delete':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->deleteFacilityTicket(); break;

        case '/facility/approve': // 給主管用的螢幕簽名頁面
            require_once BASE_PATH . '/views/admin/facility_approval_sign.php'; break;
            
        // 測試頁面
        case '/test':
            require_once BASE_PATH . '/views/test.php';
            break;

        // 匯出財務請款報表
        case '/api/tickets/export_finance':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->exportFinance();
            break;

        // ============================================
        // 【新增】首頁與總儀表板路由
        // ============================================
        case '':
        case '/':
        case '/dashboard':
        case '/admin/dashboard': // 增加相容路徑
            if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'admin') {
                header('Location: /admin/public/index.php/facility');
                exit;
            }
            require_once BASE_PATH . '/views/admin/dashboard.php';
            break;

        // 找不到路徑時的回傳
        default:
            http_response_code(404);
            echo json_encode([
                'error' => 'Endpoint Not Found',
                'debug_route' => $route
            ]);
            break;
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>系統致命錯誤 (Fatal Error)</h1>";
    echo "<p>錯誤訊息：" . $e->getMessage() . "</p>";
    echo "<p>發生檔案：" . $e->getFile() . " (第 " . $e->getLine() . " 行)</p>";
    exit;
}