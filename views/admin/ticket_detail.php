<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>工單詳細管理 - 系統管理後台</title>
    <style>
        :root { --primary-color: #1a2b3c; --secondary-color: #4a5568; --bg-color: #f7fafc; --border-color: #e2e8f0; --highlight-color: #2b6cb0; }
        body { font-family: "Inter", "Microsoft JhengHei", sans-serif; background-color: var(--bg-color); margin: 0; padding: 20px; color: #2d3748; line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 25px; }
        .header h1 { margin: 0; font-size: 22px; color: var(--primary-color); }
        .btn-back { border: 1px solid var(--border-color); color: var(--secondary-color); text-decoration: none; padding: 8px 16px; border-radius: 4px; font-size: 14px; background: white; cursor: pointer; }
        .layout { display: flex; gap: 24px; flex-wrap: wrap; align-items: flex-start; }
        .panel { background: #fff; border: 1px solid var(--border-color); padding: 25px; border-radius: 4px; flex: 2; min-width: 320px; box-sizing: border-box; }
        .sidebar { flex: 1.2; min-width: 320px; }
        h2 { font-size: 17px; margin-top: 0; margin-bottom: 20px; color: var(--primary-color); border-left: 4px solid var(--primary-color); padding-left: 12px; }
        
        .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; align-items: flex-start; }
        .info-label { width: 100px; font-size: 14px; color: #718096; font-weight: 600; padding-top: 8px; }
        .info-value { flex: 1; }
        .form-control { width: 100%; padding: 8px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; box-sizing: border-box; background-color: #fff; color: #1a202c; font-family: inherit; }
        .form-control:focus { outline: none; border-color: #2b6cb0; box-shadow: 0 0 0 1px #2b6cb0; }
        
        .itinerary-container { background: #f8fafc; border: 1px solid var(--border-color); padding: 20px; border-radius: 4px; margin-top: 20px; }
        .itinerary-item { background: #fff; padding: 12px; border-radius: 6px; border-left: 4px solid #2b6cb0; margin-bottom: 10px; position: relative; border: 1px solid #e2e8f0; border-left-width: 4px; }
        .itinerary-item .row-group { display: flex; gap: 10px; margin-bottom: 8px; }
        .itinerary-item .row-group:last-child { margin-bottom: 0; }
        .itinerary-item input { padding: 8px; border: 1px solid #cbd5e0; border-radius: 4px; font-size: 14px; width: 100%; box-sizing: border-box; }
        .btn-remove { position: absolute; top: 10px; right: 10px; background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; cursor: pointer; font-weight: 600; font-size: 12px; padding: 4px 8px; border-radius: 4px; }
        
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--secondary-color); }
        select, input[type="text"], input[type="number"], input[type="file"] { width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 14px; box-sizing: border-box; }
        
        button.btn-action { background: var(--primary-color); color: white; border: none; padding: 12px; width: 100%; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; }
        button.btn-action:disabled { background: #cbd5e0; cursor: not-allowed; }
        button.btn-outline { background: white; color: var(--highlight-color); border: 1px solid var(--highlight-color); padding: 8px 12px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 10px; }
        
        .upload-section { background: #f8fafc; border: 1px dashed #a0aec0; padding: 15px; border-radius: 4px; margin-top: 15px; display: none; }
        .approval-link-box { background: #ebf8ff; border: 1px solid #bee3f8; padding: 15px; border-radius: 4px; margin-top: 15px; display: none; }
        .approval-link-box a { color: #2b6cb0; word-break: break-all; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>工單詳細資訊</h1>
        <a href="/admin/public/index.php/admin/tickets" class="btn-back" id="btnBack">返回列表</a>
    </div>

    <div class="layout" id="mainContent">
        <div class="panel" id="editorPanel">
            <h2>派車與發包需求細節</h2>
            <div class="info-list" style="margin-bottom: 15px;">
                <div class="info-row">
                    <div class="info-label">系統單號</div>
                    <div class="info-value"><input type="text" id="tNo" class="form-control" style="background:#edf2f7; font-weight:bold; color:#2b6cb0;" readonly></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">行程名稱</div>
                    <div class="info-value">
                        <select id="tProjectNameSelect" class="form-control" onchange="toggleCustomProject(this.value, 'tProjectNameCustom')">
                            <option value="">一般工單 (不歸屬專案)</option>
                        </select>
                        <input type="text" id="tProjectNameCustom" class="form-control" placeholder="請輸入新專案名稱" style="display:none; margin-top:8px;">
                    </div>
                </div>

                <div class="info-row">
                    <div class="info-label">申請人</div>
                    <div class="info-value"><input type="text" id="tApplicant" class="form-control" placeholder="輸入申請人名稱"></div>
                </div>
                <div class="info-row">
                    <div class="info-label">開始日期</div>
                    <div class="info-value"><input type="date" id="tStartDate" class="form-control"></div>
                </div>
                <div class="info-row">
                    <div class="info-label">結束日期</div>
                    <div class="info-value"><input type="date" id="tEndDate" class="form-control"></div>
                </div>
                <div class="info-row">
                    <div class="info-label">車型數量</div>
                    <div class="info-value" style="display: flex; gap: 10px;">
                        <input type="text" id="tPax" class="form-control" placeholder="如：43人座" style="flex: 2;">
                        <input type="number" id="tBusCount" class="form-control" placeholder="台數" style="flex: 1;" min="1">
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">車長資訊</div>
                    <div class="info-value"><input type="text" id="tBusCaptain" class="form-control" placeholder="輸入車長姓名與聯絡電話 (顯示於廠商頁面)"></div>
                </div>

                <div class="info-row">
                    <div class="info-label">備註事項</div>
                    <div class="info-value"><input type="text" id="tRemarks" class="form-control" placeholder="輸入備註事項"></div>
                </div>
            </div>
            <button class="btn-outline" style="margin-top:0; border-color:#4a5568; color:#4a5568;" onclick="saveBasicInfo()">儲存基本資訊修改</button>

            <div class="itinerary-container">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div style="font-size:15px; font-weight:bold; color:#4a5568;">行程明細紀錄</div>
                        <select id="tTripType" class="form-control" style="width: auto; padding: 4px 8px;">
                            <option value="single">單日用車</option>
                            <option value="multi">多日連用 (司機隨同)</option>
                            <option value="twoway">分開接送 (去回單趟)</option>
                        </select>
                    </div>
                    <button class="btn-outline" style="margin:0; width:auto; padding:4px 12px;" onclick="addItineraryStep('', '', '', '')">+ 新增站點</button>
                </div>
                <div id="editItineraryList"></div>
                
                <div style="margin-top: 15px; display:flex; gap:10px;">
                    <button class="btn-action" style="flex:1; background:#4a5568;" onclick="saveItinerary()">儲存行程修改</button>
                    <button class="btn-outline" style="flex:1; margin:0; border-color:#ed8936; color:#ed8936;" onclick="generateUpdateText()">生成變更文案</button>
                </div>

                <div id="updateTextBox" style="display:none; margin-top:15px;">
                    <label style="color:#ed8936;">行程變更通知文案</label>
                    <textarea id="updateTextContent" rows="7" style="width:100%; padding:10px; border:1px solid #ced4da; border-radius:4px; font-size:14px; box-sizing:border-box;"></textarea>
                    <button class="btn-action" style="margin-top:10px; background:#ed8936;" onclick="copyUpdateText()">複製文案</button>
                </div>
            </div>

            <div id="signatureSection" style="display:none; margin-top:20px; border:1px solid #e2e8f0; border-radius:4px; padding:15px; background:#fff;">
                <h3 style="font-size:15px; margin-top:0; color:#22543d; border-left:4px solid #48bb78; padding-left:8px;">[ 狀態：已完成電子簽核 ]</h3>
                <img id="signatureImg" src="" style="max-width:100%; max-height:180px; display:block; margin-top:10px; border:1px dashed #cbd5e0; padding:10px; background:#f8fafc;">
            </div>
        </div>

        <div class="sidebar">
            <div class="panel" style="margin-bottom: 20px;">
                <h2>流程狀態管理</h2>
                <div class="form-group">
                    <label>當前處理階段</label>
                    <select id="tStatus">
                        <option value="pending">處理中 - 尋找廠商或報價中</option>
                        <option value="approving">待簽核 - 等待申請人確認</option>
                        <option value="approved">已審核 - 申請人已同意報價</option>
                        <option value="confirmed">已訂車 - 已向廠商確認派車</option>
                        <option value="closed">結案 - 用車或服務完畢</option>
                    </select>
                </div>
                <button class="btn-action" onclick="saveStatus()">儲存狀態變更</button>
            </div>

            <div class="panel">
                <h2>廠商報價與簽核發布</h2>
                <div id="quotesList"><div style="font-size:13px; color:#a0aec0; text-align:center;">尚未有報價紀錄</div></div>
                <button class="btn-outline" onclick="document.getElementById('uploadSection').style.display='block'">+ 上傳報價並建立簽核</button>

                <div class="upload-section" id="uploadSection">
                    <div style="font-weight:bold; font-size:14px; margin-bottom:12px; color:#1a2b3c; border-bottom:1px solid #cbd5e0; padding-bottom:5px;">上傳廠商報價資料</div>
                    <form id="manualQuoteForm" onsubmit="submitManualQuote(event)">
                        <div class="form-group">
                            <label>請選擇報價單圖檔或文件</label>
                            <input type="file" id="qFile" accept="image/*,.pdf" required>
                        </div>
                        <div class="form-group">
                            <label>得標廠商名稱</label>
                            <input type="text" id="qVendorName" placeholder="輸入得標廠商名稱" required>
                        </div>
                        <div class="form-group">
                            <label>報價總金額 (純數字)</label>
                            <input type="number" id="qAmount" placeholder="如：12000" required>
                        </div>
                        <button type="submit" class="btn-action" id="btnSubmitQuote" style="background:#2b6cb0;">儲存報價並生成簽核連結</button>
                    </form>
                </div>

                <div class="approval-link-box" id="approvalLinkBox">
                    <label style="color:#2b6cb0;">等待簽核中... 專屬網址：</label>
                    <a href="#" id="approvalUrl" target="_blank"></a>
                    <div style="font-size: 12px; color: #4a5568; margin-top: 8px;">請複製此網址傳送給申請人。申請人開啟後即可查看行程、報價單並進行簽核。</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const ticketNo = urlParams.get('no');

let isFormDirty = false;

function toggleCustomProject(val, targetId) { document.getElementById(targetId).style.display = val === 'custom' ? 'block' : 'none'; }
function getFinalProjectName(selectId, customId) {
    const val = document.getElementById(selectId).value;
    return val === 'custom' ? document.getElementById(customId).value.trim() : val;
}

document.addEventListener('DOMContentLoaded', async () => {
    await fetchProjects();
    fetchDetail();

    document.getElementById('editorPanel').addEventListener('input', function(e) {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) {
            isFormDirty = true;
        }
    });

    document.getElementById('btnBack').addEventListener('click', function(e) {
        if (isFormDirty) {
            if (!confirm('【警告】您有尚未儲存的資訊或行程修改！\n\n點擊「確定」放棄修改並離開，\n點擊「取消」留在本頁並按下儲存。')) {
                e.preventDefault(); 
            }
        }
    });

    window.addEventListener('beforeunload', function (e) {
        if (isFormDirty) {
            e.preventDefault();
            e.returnValue = ''; 
        }
    });
});

async function fetchProjects() {
    try {
        const res = await fetch('/admin/public/index.php/api/tickets/projects');
        const result = await res.json();
        if (res.ok && result.status === 'success') {
            const select = document.getElementById('tProjectNameSelect');
            select.innerHTML = '<option value="">一般工單 (不歸屬專案)</option>';
            result.data.forEach(p => { select.innerHTML += `<option value="${p}">${p}</option>`; });
            select.innerHTML += '<option value="custom">[ 新增其他專案... ]</option>';
        }
    } catch (e) { console.error("無法載入專案列表", e); }
}

async function fetchDetail() {
    if(!ticketNo) return;
    try {
        const response = await fetch('/admin/public/index.php/api/tickets/get?no=' + ticketNo);
        const result = await response.json();
        if (response.ok) {
            const details = result.data.details || {};
            
            document.getElementById('tNo').value = result.data.ticket_no;
            
            const pName = details.project_name || '';
            const selectEl = document.getElementById('tProjectNameSelect');
            const customEl = document.getElementById('tProjectNameCustom');
            
            let optionExists = false;
            for (let i = 0; i < selectEl.options.length; i++) {
                if (selectEl.options[i].value === pName) { optionExists = true; break; }
            }
            if (optionExists || pName === '') {
                selectEl.value = pName;
                customEl.style.display = 'none';
            } else {
                selectEl.value = 'custom';
                customEl.value = pName;
                customEl.style.display = 'block';
            }

            document.getElementById('tApplicant').value = result.data.applicant_name || '';
            document.getElementById('tStartDate').value = details.start_date || '';
            document.getElementById('tEndDate').value = details.end_date || '';
            document.getElementById('tPax').value = details.pax || '';
            document.getElementById('tBusCount').value = details.bus_count || 1;
            
            // 寫入車長資訊
            document.getElementById('tBusCaptain').value = details.bus_captain || '';
            
            document.getElementById('tRemarks').value = details.remarks || '';
            
            if (details.start_date && details.end_date && details.start_date !== details.end_date) {
                document.getElementById('tTripType').value = 'multi';
            } else {
                document.getElementById('tTripType').value = 'single';
            }

            let statusVal = result.data.status === 'draft' ? 'pending' : result.data.status;
            document.getElementById('tStatus').value = statusVal;
            
            renderItineraryEdit(details.itinerary, details.start_date);
            
            if (result.data.approval_token) {
                if (result.data.approval_status === 'approved') {
                    document.getElementById('signatureSection').style.display = 'block';
                    document.getElementById('signatureImg').src = `/admin/public/uploads/signatures/signature_${result.data.approval_token}.png`;
                } else {
                    const linkBox = document.getElementById('approvalLinkBox');
                    const link = `${window.location.protocol}//${window.location.host}/admin/public/index.php/approve?token=${result.data.approval_token}`;
                    linkBox.style.display = 'block';
                    linkBox.querySelector('a').href = link;
                    linkBox.querySelector('a').innerText = link;
                }
            }
            
            fetchQuotes();

            setTimeout(() => { isFormDirty = false; }, 100);
        } else {
            alert('載入失敗：' + (result.error || '未知錯誤'));
        }
    } catch (e) { alert('載入失敗，請檢查網路連線'); }
}

async function saveBasicInfo() {
    try {
        const finalProjectName = getFinalProjectName('tProjectNameSelect', 'tProjectNameCustom');
        const response = await fetch('/admin/public/index.php/api/tickets/update_basic', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ticket_no: ticketNo,
                project_name: finalProjectName, 
                applicant_name: document.getElementById('tApplicant').value,
                start_date: document.getElementById('tStartDate').value,
                end_date: document.getElementById('tEndDate').value,
                pax: document.getElementById('tPax').value,
                bus_captain: document.getElementById('tBusCaptain').value, // 儲存車長資訊
                remarks: document.getElementById('tRemarks').value,
                bus_count: document.getElementById('tBusCount').value
            })
        });
        if (response.ok) {
            isFormDirty = false; 
            alert('基本資訊已更新');
        } else alert('更新失敗');
    } catch(e) { alert('連線異常'); }
}

function renderItineraryEdit(itinerary, startDateFallback) {
    const container = document.getElementById('editItineraryList');
    container.innerHTML = '';
    if (!itinerary || itinerary.length === 0) {
        addItineraryStep(startDateFallback, '', '', ''); return;
    }
    itinerary.forEach(i => addItineraryStep(i.date || startDateFallback, i.time, i.location, i.action));
}

function addItineraryStep(date = '', time = '', loc = '', act = '') {
    const div = document.createElement('div');
    div.className = 'itinerary-item';
    div.innerHTML = `
        <button class="btn-remove" onclick="this.parentElement.remove(); isFormDirty = true;" title="移除站點">移除</button>
        <div class="row-group" style="width:85%;">
            <div style="flex:1;"><label style="font-size:12px;">日期</label><input type="date" class="date-field" value="${date}"></div>
            <div style="flex:1;"><label style="font-size:12px;">時間</label><input type="time" class="time-field" value="${time}"></div>
        </div>
        <div class="row-group">
            <div style="flex:2;"><label style="font-size:12px;">地點</label><input type="text" class="loc-field" value="${loc}" placeholder="地點"></div>
            <div style="flex:1.5;"><label style="font-size:12px;">動作/備註</label><input type="text" class="act-field" value="${act}" placeholder="說明"></div>
        </div>
    `;
    document.getElementById('editItineraryList').appendChild(div);
}

async function saveItinerary() {
    const items = document.querySelectorAll('#editItineraryList .itinerary-item');
    const newItinerary = Array.from(items).map(row => ({
        date: row.querySelector('.date-field').value,
        time: row.querySelector('.time-field').value,
        location: row.querySelector('.loc-field').value,
        action: row.querySelector('.act-field').value
    }));

    try {
        const response = await fetch('/admin/public/index.php/api/tickets/update_itinerary', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ticket_no: ticketNo, itinerary: newItinerary })
        });
        if (response.ok) {
            isFormDirty = false; 
            alert('行程修改已成功儲存至資料庫。');
        } else alert('儲存失敗');
    } catch(e) { alert('連線異常'); }
}

function generateUpdateText() {
    const typeSelect = document.getElementById('tTripType');
    const tripTypeTxt = typeSelect.options[typeSelect.selectedIndex].text;
    
    const items = document.querySelectorAll('#editItineraryList .itinerary-item');
    let route = Array.from(items).map(row => {
        const d = row.querySelector('.date-field').value;
        const dStr = d ? d.substring(5) + ' ' : '';
        const t = row.querySelector('.time-field').value;
        const l = row.querySelector('.loc-field').value;
        const a = row.querySelector('.act-field').value;
        return `[${dStr}${t}] ${l}${a ? ' (' + a + ')' : ''}`;
    }).join('\n');
    
    let sd = document.getElementById('tStartDate').value;
    let ed = document.getElementById('tEndDate').value;
    let dateStr = sd + (ed && sd !== ed ? ' 至 ' + ed : '');
    
    const text = `您好，行程已更新，請以此最新行程為準：\n\n【用車方式】${tripTypeTxt}\n【用車日期】${dateStr}\n【更新路線】\n${route}\n\n再麻煩您確認，謝謝！`;
    
    document.getElementById('updateTextContent').value = text;
    document.getElementById('updateTextBox').style.display = 'block';
    
    isFormDirty = false; 
}

function copyUpdateText() {
    navigator.clipboard.writeText(document.getElementById('updateTextContent').value).then(() => alert('已複製變更文案。'));
}

async function fetchQuotes() {
    const listDiv = document.getElementById('quotesList');
    if (!ticketNo) return;
    try {
        const response = await fetch('/admin/public/index.php/api/quotes/list_by_ticket?ticket_no=' + ticketNo);
        const result = await response.json();
        if (response.ok && result.status === 'success' && result.data.length > 0) {
            listDiv.innerHTML = '';
            result.data.forEach(q => {
                const isSelected = q.is_selected == 1;
                const fileExt = q.quote_file_path.split('.').pop().toLowerCase();
                const isImg = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExt);

                listDiv.innerHTML += `
                    <div class="quote-card ${isSelected ? 'selected' : ''}" style="margin-bottom:15px; border:1px solid #e2e8f0; border-radius:4px; overflow:hidden; background:#fff;">
                        <div style="padding:12px; background:${isSelected ? '#f0fff4' : '#f8fafc'}; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                            <div><span style="font-weight:bold; color:#1a2b3c;">${q.vendor_name}</span>${isSelected ? '<span style="margin-left:8px; font-size:11px; background:#48bb78; color:white; padding:2px 6px; border-radius:3px;">得標</span>' : ''}</div>
                            <div style="font-family:monospace; font-weight:bold; color:#c05621;">$ ${Number(q.amount).toLocaleString()}</div>
                        </div>
                        <div style="padding:10px; text-align:center;">
                            ${isImg ? `<a href="${q.quote_file_path}" target="_blank"><img src="${q.quote_file_path}" style="max-width:100%; max-height:100px; border:1px solid #eee;"></a>` : `<a href="${q.quote_file_path}" target="_blank" style="color:#2b6cb0; text-decoration:none; font-weight:bold;">[ 開啟 PDF 附件 ]</a>`}
                        </div>
                    </div>
                `;
            });
        }
    } catch (e) { console.error("讀取報價失敗", e); }
}

async function saveStatus() {
    const btn = document.querySelector('.btn-action');
    btn.disabled = true;
    try {
        await fetch('/admin/public/index.php/api/tickets/update', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ticket_no: ticketNo, status: document.getElementById('tStatus').value })
        });
        alert('工單狀態已更新');
    } catch (e) { alert('連線失敗'); } finally { btn.disabled = false; }
}

async function submitManualQuote(event) {
    event.preventDefault();
    const btn = document.getElementById('btnSubmitQuote');
    btn.disabled = true; 
    btn.innerText = '系統處理中...';

    const formData = new FormData();
    formData.append('ticket_no', ticketNo);
    formData.append('quote_file', document.getElementById('qFile').files[0]);
    formData.append('vendor_name', document.getElementById('qVendorName').value);
    formData.append('amount', document.getElementById('qAmount').value);

    try {
        const response = await fetch('/admin/public/index.php/api/quotes/submit_manual', {
            method: 'POST', body: formData
        });
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            document.getElementById('uploadSection').style.display = 'none';
            const linkBox = document.getElementById('approvalLinkBox');
            linkBox.style.display = 'block';
            linkBox.querySelector('a').href = result.approval_url;
            linkBox.querySelector('a').innerText = result.approval_url;
            
            document.getElementById('tStatus').value = 'approving';
            saveStatus(); 
            fetchQuotes(); 
            alert('報價資料已建立，簽核連結生成完畢。');
        } else {
            alert('上傳失敗：' + (result.error || '未知錯誤'));
            btn.disabled = false; btn.innerText = '儲存報價並生成簽核連結';
        }
    } catch (e) {
        alert('連線異常，請檢查網路');
        btn.disabled = false; btn.innerText = '儲存報價並生成簽核連結';
    }
}
</script>

</body>
</html>