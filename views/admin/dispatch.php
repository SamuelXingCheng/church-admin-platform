<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>建立工單 - 教會行政管理系統</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f8; color: #333; margin: 0; padding: 15px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #2c3e50; font-size: 22px; }
        .btn-link { background: #6c757d; color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-size: 14px; font-weight: bold; transition: background 0.2s; }
        .btn-link:hover { background: #5a6268; }
        
        .container { display: flex; flex-direction: column; gap: 20px; max-width: 1400px; margin: 0 auto; }
        @media (min-width: 992px) { .container { flex-direction: row; align-items: flex-start; } }

        .panel { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); flex: 1; width: 100%; box-sizing: border-box; border: 1px solid #e2e8f0; }
        h2 { font-size: 16px; margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px; color: #2c3e50; margin-bottom: 20px; }
        
        .form-group { margin-bottom: 15px; }
        .row { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 15px; }
        .col { flex: 1; min-width: 140px; } 
        
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 13px; color: #4a5568; }
        input[type="text"], input[type="date"], input[type="time"], input[type="file"], select, textarea { 
            width: 100%; padding: 10px 12px; border: 1px solid #ced4da; border-radius: 4px; box-sizing: border-box; font-size: 14px; 
        }
        select { background-color: #fff; }
        
        button { background-color: #2b6cb0; color: white; border: none; padding: 12px 15px; cursor: pointer; border-radius: 4px; font-size: 15px; font-weight: bold; width: 100%; transition: background 0.2s; }
        button:hover { background-color: #2c5282; }
        button:disabled { background-color: #cbd5e0; cursor: not-allowed; }
        .btn-success { background-color: #2f855a; }
        .btn-success:hover { background-color: #276749; }
        .btn-secondary { background-color: #718096; color: white; width: auto; padding: 8px 15px; font-size: 13px; margin-bottom: 10px; }
        
        #adjustmentPanel, #finalPanel { display: none; }
        .alert-warning { background-color: #fffaf0; color: #c05621; border: 1px solid #feebc8; padding: 12px; border-radius: 4px; font-size: 14px; margin-bottom: 15px; display: none; font-weight: bold; }
        .copy-box { background: #f8f9fa; padding: 15px; border: 1px dashed #2b6cb0; font-family: inherit; white-space: pre-wrap; margin-bottom: 15px; line-height: 1.6; font-size: 14px; border-radius: 4px; }
        
        .itinerary-list { margin-bottom: 15px; }
        .itinerary-item { background: #f8fafc; padding: 12px; border-radius: 6px; border-left: 4px solid #2b6cb0; margin-bottom: 10px; position: relative; border: 1px solid #e2e8f0; border-left-width: 4px; }
        .itinerary-item .row-group { display: flex; gap: 10px; margin-bottom: 8px; }
        .itinerary-item .row-group:last-child { margin-bottom: 0; }
        .itinerary-item .btn-remove { position: absolute; top: 10px; right: 10px; color: #e53e3e; font-weight: bold; border: none; background: none; cursor: pointer; padding: 5px; width: auto; font-size: 14px; }
        
        .overnight-tag { background: #805ad5; color: white; padding: 3px 8px; border-radius: 3px; font-size: 12px; display: none; margin-left: 5px; vertical-align: middle; }
    </style>
</head>
<body>

<div class="header">
    <h1>建立工單</h1>
    <a href="/admin/public/index.php/admin/tickets" class="btn-link">回工單管理列表</a>
</div>

<div class="container">
    <div class="panel">
        <h2>1. 原始訊息與截圖解析</h2>
        <div class="form-group">
            <label>工單類別</label>
            <select id="ticketCategory">
                <option value="bus">遊覽車調度</option>
                <option value="repair">大樓修繕維護 (擴充預留)</option>
                <option value="procurement">設備採購請款 (擴充預留)</option>
            </select>
        </div>
        <div class="row" style="margin-bottom:0;">
            <div class="col form-group">
                <label>申請人姓名 / 單位</label>
                <input type="text" id="applicantName" placeholder="如：南區 張弟兄">
            </div>
            <div class="col form-group">
                <label>行程名稱 (專案歸屬)</label>
                <select id="projectNameSelect" onchange="toggleCustomProject(this.value, 'projectNameCustom')">
                    <option value="">一般工單 (不歸屬專案)</option>
                </select>
                <input type="text" id="projectNameCustom" placeholder="請輸入新專案名稱" style="display:none; margin-top:8px;">
            </div>
        </div>
        <div class="form-group">
            <label>通訊軟體原始需求 (文字)</label>
            <textarea id="messageContent" rows="4" placeholder="貼上對話紀錄或文字需求..."></textarea>
        </div>
        <div class="form-group">
            <label>或上傳行程截圖 (圖片)</label>
            <input type="file" id="messageImage" accept="image/*">
            <div style="font-size: 12px; color: #718096; margin-top: 5px;">系統將自動透過 AI 視覺辨識圖片中的行程細節。</div>
        </div>
        <div style="display: flex; gap: 10px;">
            <button id="parseBtn" onclick="parseMessage()" style="flex: 2;">執行 AI 智慧解析</button>
            <button type="button" onclick="manualEntry()" style="flex: 1; background-color: #718096;">手動填寫 (跳過 AI)</button>
        </div>
        <div id="parseStatus" style="margin-top: 15px; font-size: 14px; font-weight: bold; color: #2b6cb0; text-align: center;"></div>
    </div>

    <div class="panel" id="adjustmentPanel">
        <h2>2. 資料確認與微調</h2>
        
        <div id="durationAlert" class="alert-warning">
            系統防呆提示：偵測到「單日」總行程已達 <span id="calcHours"></span> 小時，可能超過法規 11 小時限制。
        </div>
        
        <div class="row">
            <div class="col form-group">
                <label>用車方式</label>
                <select id="adjTripType" style="border-color:#2b6cb0; font-weight:bold; color:#2b6cb0;">
                    <option value="single">單日用車</option>
                    <option value="multi">多日連用 (司機隨同過夜)</option>
                    <option value="twoway">分開接送 (去程與回程單趟)</option>
                </select>
            </div>
            <div class="col form-group">
                <label>整體出發日</label>
                <input type="date" id="adjStartDate" onchange="checkLogic()">
            </div>
            <div class="col form-group">
                <label>整體結束日 <span id="overnightTag" class="overnight-tag">跨日行程</span></label>
                <input type="date" id="adjEndDate" onchange="checkLogic()">
            </div>
        </div>
        
        <label style="color: #2b6cb0; margin-top: 10px; font-weight: 600; display: block; margin-bottom: 5px;">行程明細 (依站點排序)</label>
        <div id="itineraryList" class="itinerary-list"></div>
        <button type="button" class="btn-secondary" onclick="addStep('', '', '', '')">+ 新增站點</button>

        <div class="row">
            <div class="col form-group">
                <label>車型規格 (如: 43人座)</label>
                <input type="text" id="adjPax">
            </div>
            <div class="col form-group">
                <label>訂車數量 (台)</label>
                <input type="number" id="adjBusCount" value="1" min="1">
            </div>
        </div>

        <div class="form-group">
            <label>備註事項</label>
            <textarea id="adjRemarks" rows="2"></textarea>
        </div>
        <button class="btn-success" id="confirmBtn" onclick="confirmAndCreate()">確認無誤並正式建單</button>
    </div>

    <div class="panel" id="finalPanel" style="flex: 0.9;">
        <h2>3. 派車單成立</h2>
        <div style="margin-bottom: 15px; font-weight: bold; color: #2b6cb0; font-size: 16px;">系統單號：<span id="finalTicketNo"></span></div>
        <label>給廠商的詢價文案</label>
        <div class="copy-box" id="vendorQuoteText"></div>
        <button class="btn-success" onclick="copyQuoteText()">複製文案至通訊軟體</button>
        <button class="btn-secondary" onclick="location.href='/admin/public/index.php/admin/tickets'" style="margin-top: 15px; width: 100%; padding: 12px;">前往工單管理中心</button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', fetchProjects);

async function fetchProjects() {
    try {
        const res = await fetch('/admin/public/index.php/api/tickets/projects');
        const result = await res.json();
        if (res.ok && result.status === 'success') {
            const select = document.getElementById('projectNameSelect');
            select.innerHTML = '<option value="">一般工單 (不歸屬專案)</option>';
            result.data.forEach(p => { select.innerHTML += `<option value="${p}">${p}</option>`; });
            select.innerHTML += '<option value="custom">新增其他專案...</option>';
        }
    } catch (e) { console.error("無法載入專案列表", e); }
}

function toggleCustomProject(val, targetId) { document.getElementById(targetId).style.display = val === 'custom' ? 'block' : 'none'; }
function getFinalProjectName(selectId, customId) {
    const val = document.getElementById(selectId).value;
    return val === 'custom' ? document.getElementById(customId).value.trim() : val;
}

async function parseMessage() {
    const btn = document.getElementById('parseBtn');
    const msg = document.getElementById('messageContent').value.trim();
    const imgFile = document.getElementById('messageImage').files[0];
    if (!msg && !imgFile) { alert('請輸入文字需求或上傳行程截圖'); return; }

    btn.disabled = true;
    document.getElementById('parseStatus').innerText = 'AI 視覺與語意分析中，請稍候...';
    document.getElementById('adjustmentPanel').style.display = 'none';
    document.getElementById('finalPanel').style.display = 'none';

    const formData = new FormData();
    formData.append('message', msg);
    if (imgFile) formData.append('image', imgFile);

    try {
        const res = await fetch('/admin/public/index.php/api/ticket/parse', { method: 'POST', body: formData });
        const result = await res.json();
        if (res.ok && result.status === 'success') {
            fillAdjustmentForm(result.data.details);
            document.getElementById('adjustmentPanel').style.display = 'block';
            document.getElementById('parseStatus').innerText = '解析完成。請於右側面板確認。';
            window.scrollTo({ top: document.getElementById('adjustmentPanel').offsetTop, behavior: 'smooth' });
        } else {
            alert('解析失敗：' + (result.error || '未知錯誤'));
            document.getElementById('parseStatus').innerText = '解析失敗。';
        }
    } catch (e) { alert('系統連線失敗'); document.getElementById('parseStatus').innerText = '連線異常。'; } 
    finally { btn.disabled = false; }
}

// 新增：手動輸入模式
function manualEntry() {
    document.getElementById('parseStatus').innerText = '已切換為手動輸入模式，請於下方自行填寫行程。';
    document.getElementById('parseStatus').style.color = '#718096';
    fillAdjustmentForm({}); // 傳入空物件
    document.getElementById('adjustmentPanel').style.display = 'block';
    window.scrollTo({ top: document.getElementById('adjustmentPanel').offsetTop, behavior: 'smooth' });
}

// 修正：確保 details 為空時不會報錯
function fillAdjustmentForm(details) {
    details = details || {}; // 防呆：如果沒有資料就給空物件
    
    document.getElementById('adjStartDate').value = details.start_date || '';
    document.getElementById('adjEndDate').value = details.end_date || details.start_date || '';
    document.getElementById('adjPax').value = details.pax || '';
    document.getElementById('adjRemarks').value = details.remarks || '';
    
    // 自動判斷用車方式
    if (details.start_date && details.end_date && details.start_date !== details.end_date) {
        document.getElementById('adjTripType').value = 'multi';
    } else {
        document.getElementById('adjTripType').value = 'single';
    }

    const container = document.getElementById('itineraryList');
    container.innerHTML = '';
    
    if (details.itinerary && Array.isArray(details.itinerary)) {
        details.itinerary.forEach(item => addStep(item.date || details.start_date, item.time, item.location, item.action));
    } else {
        // 如果是手動模式，預設給兩行空白站點
        addStep(details.start_date || '', details.start_time || '', details.pickup_location || '', '出發');
        addStep(details.end_date || details.start_date || '', details.end_time || '', details.destination || '', '抵達');
    }
    checkLogic();
}

// 站點加入 date 欄位，並排版為兩行
function addStep(date = '', time = '', loc = '', act = '') {
    const div = document.createElement('div');
    div.className = 'itinerary-item';
    div.innerHTML = `
        <button class="btn-remove" onclick="this.parentElement.remove(); checkLogic();" title="移除站點">✕</button>
        <div class="row-group" style="width: 85%;">
            <div style="flex:1;"><label style="font-size:12px;">日期</label><input type="date" class="date-field" value="${date}" onchange="checkLogic()"></div>
            <div style="flex:1;"><label style="font-size:12px;">時間</label><input type="time" class="time-field" value="${time}" onchange="checkLogic()"></div>
        </div>
        <div class="row-group">
            <div style="flex:2;"><label style="font-size:12px;">地點</label><input type="text" class="loc-field" value="${loc}" placeholder="地點"></div>
            <div style="flex:1.5;"><label style="font-size:12px;">動作/備註</label><input type="text" class="act-field" value="${act}" placeholder="說明"></div>
        </div>
    `;
    document.getElementById('itineraryList').appendChild(div);
}

function checkLogic() {
    const sDate = document.getElementById('adjStartDate').value;
    const eDate = document.getElementById('adjEndDate').value;
    document.getElementById('overnightTag').style.display = (sDate && eDate && sDate !== eDate) ? 'inline-block' : 'none';

    // 全新邏輯：將時數按「天」分組計算，避免跨日相減引發錯誤警告
    const items = document.querySelectorAll('.itinerary-item');
    let dailyHours = {};
    
    items.forEach(row => {
        const d = row.querySelector('.date-field').value || sDate;
        const t = row.querySelector('.time-field').value;
        if (d && t) {
            if (!dailyHours[d]) dailyHours[d] = [];
            dailyHours[d].push(new Date(`${d}T${t}:00`));
        }
    });

    let over11 = false;
    let maxH = 0;
    for (let d in dailyHours) {
        let times = dailyHours[d].sort((a,b) => a - b);
        if (times.length >= 2) {
            let h = (times[times.length - 1] - times[0]) / 3600000;
            if (h > maxH) maxH = h;
            if (h > 11) over11 = true;
        }
    }

    const alertBox = document.getElementById('durationAlert');
    if (over11) {
        document.getElementById('calcHours').innerText = maxH.toFixed(1);
        alertBox.style.display = 'block';
    } else {
        alertBox.style.display = 'none';
    }
}

async function confirmAndCreate() {
    const btn = document.getElementById('confirmBtn');
    const category = document.getElementById('ticketCategory').value;
    const items = document.querySelectorAll('.itinerary-item');
    const itinerary = Array.from(items).map(row => ({
        date: row.querySelector('.date-field').value, // 寫入獨立日期
        time: row.querySelector('.time-field').value,
        location: row.querySelector('.loc-field').value,
        action: row.querySelector('.act-field').value
    }));

    const finalProjectName = getFinalProjectName('projectNameSelect', 'projectNameCustom');

    const finalDetails = {
        project_name: finalProjectName, 
        start_date: document.getElementById('adjStartDate').value,
        end_date: document.getElementById('adjEndDate').value,
        pax: document.getElementById('adjPax').value,
        bus_count: parseInt(document.getElementById('adjBusCount').value) || 1, // 新增這行
        remarks: document.getElementById('adjRemarks').value,
        itinerary
    };

    btn.disabled = true;
    try {
        const res = await fetch('/admin/public/index.php/api/ticket/create', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ category: category, applicant_name: document.getElementById('applicantName').value, details: finalDetails })
        });
        const result = await res.json();
        if (res.ok) {
            document.getElementById('finalTicketNo').innerText = result.ticket_no;
            generateVendorQuote(finalDetails);
            document.getElementById('finalPanel').style.display = 'block';
            window.scrollTo({ top: document.getElementById('finalPanel').offsetTop, behavior: 'smooth' });
        } else { alert('建單失敗：' + (result.error || '未知錯誤')); }
    } catch (e) { alert('建單連線失敗'); } finally { btn.disabled = false; }
}

function generateVendorQuote(d) {
    const typeSelect = document.getElementById('adjTripType');
    const tripTypeTxt = typeSelect.options[typeSelect.selectedIndex].text;

    let route = d.itinerary.map(i => {
        let dStr = i.date ? i.date.substring(5) + ' ' : ''; // 只取 MM-DD 讓排版乾淨
        return `[${dStr}${i.time}] ${i.location}${i.action ? ' (' + i.action + ')' : ''}`;
    }).join('\n');
    
    const template = `您好，詢價行程如下：\n\n【用車方式】${tripTypeTxt}\n【用車日期】${d.start_date}${d.start_date !== d.end_date ? ' 至 ' + d.end_date : ''}\n【需求車款】${d.pax} (共 ${d.bus_count} 台)\n【行程路線】\n${route}\n【備註】${d.remarks || '無'}\n\n再請協助報價，謝謝！`;
    document.getElementById('vendorQuoteText').innerText = template;
}

function copyQuoteText() {
    navigator.clipboard.writeText(document.getElementById('vendorQuoteText').innerText).then(() => alert('已成功複製文案'));
}
</script>

</body>
</html>