<?php
/**
 * Church Admin Platform - Front Controller
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BASE_PATH', dirname(__DIR__));

try {
    require_once BASE_PATH . '/app/Services/EnvLoader.php';
    EnvLoader::load(BASE_PATH . '/.env');
    require_once BASE_PATH . '/config/database.php';

    // 1. 取得原始 URI 路徑
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    // 2. 定義基礎路徑
    $basePath = '/admin/public'; 
    
    // 3. 核心修正：逐步過濾路由字串
    $route = str_replace($basePath, '', $requestUri);
    $route = str_replace('/index.php', '', $route);
    
    if ($route === '' || $route === '/') {
        $route = '/';
    }

    // 4. 路由分發
    switch ($route) {
        // --- [新增] 實體網頁：廠商群組派車回填入口 ---
        case '/vendor': 
            require_once BASE_PATH . '/views/vendor_portal.php';
            break;

        case '/admin/requesters':
            require_once BASE_PATH . '/views/admin/requesters.php'; break;

        // --- [新增] 實體網頁：工單群組管理 ---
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
        
        // 軌道 A: 後台 - 歷史工單列表
        case '/admin/tickets':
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

        // 測試頁面
        case '/test':
            require_once BASE_PATH . '/views/test.php';
            break;

        // 首頁
        case '/':
            echo "Church Admin Platform API is running.";
            break;
        
        // 匯出財務請款報表
        case '/api/tickets/export_finance':
            require_once BASE_PATH . '/app/Controllers/TicketController.php';
            (new TicketController())->exportFinance();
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