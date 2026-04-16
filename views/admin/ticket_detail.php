<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>工單詳細管理 - 系統管理後台</title>
    <style>
        :root {
            --primary-color: #1a2b3c; --secondary-color: #4a5568; --bg-color: #f7fafc; 
            --border-color: #e2e8f0; --success-bg: #f0fff4; --highlight-color: #2b6cb0;
        }
        body { font-family: "Inter", "Microsoft JhengHei", sans-serif; background-color: var(--bg-color); margin: 0; padding: 20px; color: #2d3748; line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 25px; }
        .header h1 { margin: 0; font-size: 22px; color: var(--primary-color); }
        .btn-back { border: 1px solid var(--border-color); color: var(--secondary-color); text-decoration: none; padding: 8px 16px; border-radius: 4px; font-size: 14px; background: white; }
        .layout { display: flex; gap: 24px; flex-wrap: wrap; align-items: flex-start; }
        .panel { background: #fff; border: 1px solid var(--border-color); padding: 25px; border-radius: 4px; flex: 2; min-width: 320px; box-sizing: border-box; }
        .sidebar { flex: 1.2; min-width: 320px; }
        h2 { font-size: 17px; margin-top: 0; margin-bottom: 20px; color: var(--primary-color); border-left: 4px solid var(--primary-color); padding-left: 12px; }
        
        .info-row { display: flex; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .info-label { width: 120px; font-size: 14px; color: #718096; font-weight: 500; }
        .info-value { flex: 1; font-size: 15px; font-weight: 600; color: #1a202c; }
        .itinerary-container { background: #f8fafc; border: 1px solid var(--border-color); padding: 20px; border-radius: 4px; margin-top: 20px; }
        .route-item { display: flex; gap: 15px; margin-bottom: 12px; padding-left: 10px; position: relative; }
        .route-item::before { content: ""; position: absolute; left: 0; top: 8px; width: 6px; height: 6px; background: var(--primary-color); border-radius: 50%; }
        .route-time { font-family: monospace; font-weight: bold; color: var(--primary-color); width: 60px; }
        
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--secondary-color); }
        select, input[type="text"], input[type="number"], input[type="file"] { width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 14px; box-sizing: border-box; }
        
        button.btn-action { background: var(--primary-color); color: white; border: none; padding: 12px; width: 100%; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; }
        button.btn-action:disabled { background: #cbd5e0; cursor: not-allowed; }
        button.btn-outline { background: white; color: var(--highlight-color); border: 1px solid var(--highlight-color); padding: 8px 12px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 10px; }
        
        .quote-card { border: 1px solid var(--border-color); border-radius: 4px; padding: 12px; margin-bottom: 12px; background: white; }
        .quote-card.selected { border-color: #48bb78; background: var(--success-bg); border-left: 4px solid #48bb78; }
        .quote-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; border-bottom: 1px dashed var(--border-color); padding-bottom: 8px; }
        
        .upload-section { background: #f8fafc; border: 1px dashed #a0aec0; padding: 15px; border-radius: 4px; margin-top: 15px; display: none; }
        .approval-link-box { background: #ebf8ff; border: 1px solid #bee3f8; padding: 15px; border-radius: 4px; margin-top: 15px; display: none; }
        .approval-link-box a { color: #2b6cb0; word-break: break-all; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>工單詳細資訊</h1>
        <a href="/admin/public/index.php/admin/tickets" class="btn-back">返回列表</a>
    </div>

    <div class="layout" id="mainContent">
        <div class="panel">
            <h2>派車與發包需求細節</h2>
            <div class="info-list">
                <div class="info-row"><div class="info-label">系統單號</div><div class="info-value" id="tNo">載入中...</div></div>
                <div class="info-row"><div class="info-label">申請人</div><div class="info-value" id="tApplicant">載入中...</div></div>
                <div class="info-row"><div class="info-label">執行日期</div><div class="info-value" id="tDate">載入中...</div></div>
                <div class="info-row"><div class="info-label">車型人數</div><div class="info-value" id="tPax">載入中...</div></div>
                <div class="info-row"><div class="info-label">備註事項</div><div class="info-value" id="tRemarks">載入中...</div></div>
            </div>
            <div class="itinerary-container">
                <div class="itinerary-title">行程明細紀錄</div>
                <div id="tItinerary">載入中...</div>
            </div>
        </div>

        <div class="sidebar">
            <div class="panel" style="margin-bottom: 20px;">
                <h2>流程狀態管理</h2>
                <div class="form-group">
                    <label>當前處理階段</label>
                    <select id="tStatus">
                        <option value="draft">草稿 - 尚未分派</option>
                        <option value="pending">處理中 - 尋找廠商/報價中</option>
                        <option value="approving">待簽核 - 等待申請人確認</option>
                        <option value="confirmed">已訂車 - 申請人與廠商已確認</option>
                        <option value="closed">已結案 - 用車/服務完畢</option>
                    </select>
                </div>
                <button class="btn-action" onclick="saveStatus()">儲存狀態變更</button>
            </div>

            <div class="panel">
                <h2>廠商報價與簽核發布</h2>
                <div id="quotesList"><div style="font-size:13px; color:#a0aec0; text-align:center;">尚未有報價紀錄</div></div>
                <button class="btn-outline" onclick="document.getElementById('uploadSection').style.display='block'">+ 上傳估價單並建立簽核</button>

                <div class="upload-section" id="uploadSection">
                    <div style="font-weight:bold; font-size:14px; margin-bottom:12px; color:#1a2b3c; border-bottom:1px solid #cbd5e0; padding-bottom:5px;">AI 視覺辨識報價單</div>
                    <div class="form-group">
                        <label>請選擇報價單圖檔 (截圖或照片)</label>
                        <input type="file" id="qFile" accept="image/*,.pdf">
                    </div>
                    <button class="btn-action" id="btnParseAI" onclick="parseQuoteAI()" style="background:#4a5568;">執行 AI 智慧解析</button>
                    
                    <div id="quoteEditArea" style="display:none; margin-top: 15px; border-top: 1px dashed #a0aec0; padding-top: 15px;">
                        <div class="form-group"><label>辨識結果：廠商名稱 (可手動修改)</label><input type="text" id="qVendorName"></div>
                        <div class="form-group"><label>辨識結果：報價金額 (可手動修改)</label><input type="number" id="qAmount"></div>
                        <button class="btn-action" id="btnSubmitQuote" onclick="submitQuoteAndGenerateLink()" style="background:#2b6cb0;">儲存報價並生成簽核連結</button>
                    </div>
                </div>

                <div class="approval-link-box" id="approvalLinkBox">
                    <label style="color:#2b6cb0;">專屬單次簽核網址已生成：</label>
                    <a href="#" id="approvalUrl" target="_blank"></a>
                    <div style="font-size: 12px; color: #4a5568; margin-top: 8px;">請複製此網址傳送給申請人。申請人開啟後即可查看行程、報價單截圖並進行簽核。</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const ticketNo = urlParams.get('no');
let currentTicketData = null;

document.addEventListener('DOMContentLoaded', fetchDetail);

// 獲取工單基本資料
async function fetchDetail() {
    if(!ticketNo) return;
    try {
        const response = await fetch('/admin/public/index.php/api/tickets/get?no=' + ticketNo);
        const result = await response.json();
        if (response.ok) {
            currentTicketData = result.data;
            const details = result.data.details || {};
            document.getElementById('tNo').innerText = result.data.ticket_no;
            document.getElementById('tApplicant').innerText = result.data.applicant_name;
            document.getElementById('tStatus').value = result.data.status;
            document.getElementById('tPax').innerText = details.pax || '未填寫';
            document.getElementById('tRemarks').innerText = details.remarks || '無';
            document.getElementById('tDate').innerText = details.start_date + (details.end_date && details.start_date !== details.end_date ? ` 至 ${details.end_date}` : '');
            
            const itineraryDiv = document.getElementById('tItinerary');
            itineraryDiv.innerHTML = '';
            if(details.itinerary) {
                details.itinerary.forEach(i => itineraryDiv.innerHTML += `<div class="route-item"><div class="route-time">${i.time}</div><div class="route-desc">${i.location}</div></div>`);
            }
            
            // 讀取完工單後，呼叫獨立出來的 fetchQuotes 函數
            fetchQuotes();
        }
    } catch (e) { alert('載入失敗'); }
}

// 獨立出來的：獲取該工單所有歷史報價清單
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
                    <div class="quote-card ${isSelected ? 'selected' : ''}" style="margin-bottom: 20px; border: 1px solid #e2e8f0; border-radius: 4px; overflow: hidden; background: #fff;">
                        <div style="padding: 12px; background: ${isSelected ? '#f0fff4' : '#f8fafc'}; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span style="font-weight: bold; color: #1a2b3c;">${q.vendor_name}</span>
                                ${isSelected ? '<span style="margin-left: 8px; font-size: 11px; background: #48bb78; color: white; padding: 2px 6px; border-radius: 3px;">得標</span>' : ''}
                            </div>
                            <div style="font-family: monospace; font-weight: bold; color: #c05621;">
                                $ ${Number(q.amount).toLocaleString()}
                            </div>
                        </div>
                        
                        <div style="padding: 10px; text-align: center; background: #fff;">
                            ${isImg ? 
                                `<a href="${q.quote_file_path}" target="_blank">
                                    <img src="${q.quote_file_path}" style="max-width: 100%; max-height: 150px; border: 1px solid #eee; border-radius: 2px;">
                                 </a>` : 
                                `<a href="${q.quote_file_path}" target="_blank" style="display: inline-block; padding: 20px; color: #2b6cb0; text-decoration: none; font-size: 13px; border: 1px dashed #cbd5e0; width: 80%;">
                                    📄 開啟 PDF 報價文件
                                 </a>`
                            }
                        </div>
                        
                        <div style="padding: 8px 12px; font-size: 11px; color: #a0aec0; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between;">
                            <span>上傳時間：${q.created_at.substring(0, 16)}</span>
                            <a href="${q.quote_file_path}" download style="color: #4a5568; text-decoration: none;">下載檔案</a>
                        </div>
                    </div>
                `;
            });
        } else {
            listDiv.innerHTML = '<div style="font-size:13px; color:#a0aec0; text-align:center; padding: 20px; border: 1px dashed #e2e8f0;">尚未上傳任何報價單</div>';
        }
    } catch (e) {
        console.error("無法讀取報價紀錄", e);
    }
}

async function saveStatus() {
    const btn = document.querySelector('.btn-action');
    btn.disabled = true;
    try {
        await fetch('/admin/public/index.php/api/tickets/update', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ticket_no: ticketNo, status: document.getElementById('tStatus').value })
        });
        alert('狀態已儲存');
    } catch (e) { alert('連線失敗'); } finally { btn.disabled = false; }
}

async function parseQuoteAI() {
    const fileInput = document.getElementById('qFile');
    const file = fileInput.files[0];
    if(!file) { alert('請先選擇報價單圖檔'); return; }
    
    const btn = document.getElementById('btnParseAI');
    btn.disabled = true; 
    btn.innerText = 'AI 視覺分析中，請稍候...';

    const formData = new FormData();
    formData.append('quote_file', file);

    try {
        const response = await fetch('/admin/public/index.php/api/quotes/parse', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            document.getElementById('qVendorName').value = result.data.vendor_name;
            document.getElementById('qAmount').value = result.data.amount;
            
            document.getElementById('btnSubmitQuote').dataset.fileUrl = result.data.file_url;
            
            document.getElementById('quoteEditArea').style.display = 'block';
            btn.style.display = 'none';
        } else {
            alert('解析失敗：' + (result.error || '未知錯誤'));
            btn.disabled = false;
            btn.innerText = '重新執行分析';
        }
    } catch (e) {
        alert('連線異常，請檢查網路狀態');
        btn.disabled = false;
        btn.innerText = '重新執行分析';
    }
}

async function submitQuoteAndGenerateLink() {
    const btn = document.getElementById('btnSubmitQuote');
    const vName = document.getElementById('qVendorName').value;
    const vAmount = document.getElementById('qAmount').value;
    const fileUrl = btn.dataset.fileUrl; 

    if (!vName || !vAmount || !fileUrl) {
        alert('請確認資料填寫完整且檔案已上傳。'); return;
    }

    btn.disabled = true; 
    btn.innerText = '系統處理與加密生成中...';

    try {
        const response = await fetch('/admin/public/index.php/api/quotes/submit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ticket_no: ticketNo,
                vendor_name: vName,
                amount: vAmount,
                file_url: fileUrl
            })
        });
        const result = await response.json();

        if (response.ok && result.status === 'success') {
            document.getElementById('uploadSection').style.display = 'none';
            const linkBox = document.getElementById('approvalLinkBox');
            linkBox.style.display = 'block';
            linkBox.querySelector('a').href = result.approval_url;
            linkBox.querySelector('a').innerText = result.approval_url;
            
            document.getElementById('tStatus').value = 'approving';
            
            // 成功建立報價單後，重新呼叫 fetchQuotes() 更新右側的報價列表
            fetchQuotes(); 
            
            alert('報價單已成功建檔，專屬簽核網址已生成！');
        } else {
            alert('生成失敗：' + (result.error || '未知錯誤'));
            btn.disabled = false; btn.innerText = '重新嘗試';
        }
    } catch (e) {
        alert('連線異常，請檢查網路');
        btn.disabled = false; btn.innerText = '重新嘗試';
    }
}
</script>

</body>
</html>