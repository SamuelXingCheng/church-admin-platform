<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>工單群組管理 - 教會行政管理系統</title>
    <style>
        body { font-family: "Segoe UI", "Microsoft JhengHei", sans-serif; background-color: #f4f6f8; margin: 0; padding: 15px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
        h1 { font-size: 20px; color: #2c3e50; margin: 0; }
        .btn-primary { padding: 8px 16px; background: #2c3e50; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; }
        .table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 14px; }
        .table th { background-color: #f8fafc; color: #4a5568; font-weight: 600; }
        .btn-link { background: #2b6cb0; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: bold; }
        .ticket-tags { font-size: 12px; color: #4a5568; background: #edf2f7; padding: 4px 8px; border-radius: 4px; display: inline-block; margin: 2px; border: 1px solid #cbd5e0; }
    </style>
</head>
<body>

<div class="header">
    <h1>工單群組 (廠商打包) 管理</h1>
    <a href="/admin/public/index.php/admin/tickets" class="btn-primary">返回工單列表</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>建立時間</th>
            <th>群組名稱</th>
            <th>發送對象 (廠商)</th>
            <th>包含工單數量與明細</th>
            <th>操作</th>
        </tr>
    </thead>
    <tbody id="groupListBody">
        <tr><td colspan="5" style="text-align:center; padding:30px; color:#718096;">載入中...</td></tr>
    </tbody>
</table>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res = await fetch('/admin/public/index.php/api/dispatch_groups/list');
        const result = await res.json();
        const tbody = document.getElementById('groupListBody');
        tbody.innerHTML = '';
        
        if (result.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:30px; color:#718096;">尚無群組資料</td></tr>';
            return;
        }

        result.data.forEach(g => {
            let tTags = g.ticket_list ? g.ticket_list.split(', ').map(t => `<span class="ticket-tags">${t}</span>`).join('') : '<span style="color:#a0aec0;">無工單</span>';
            const url = `${window.location.protocol}//${window.location.host}/admin/public/index.php/vendor?token=${g.token}`;
            
            tbody.innerHTML += `
                <tr>
                    <td style="color:#718096;">${g.created_at}</td>
                    <td><strong>${g.group_name}</strong></td>
                    <td style="color:#2b6cb0; font-weight:bold;">${g.vendor_name}</td>
                    <td><div style="margin-bottom:5px; font-weight:bold; color:#c05621;">共 ${g.ticket_count} 筆</div>${tTags}</td>
                    <td><button class="btn-link" onclick="copyLink('${url}')">複製廠商專屬連結</button></td>
                </tr>
            `;
        });
    } catch(e) { alert('載入失敗'); }
});

function copyLink(url) {
    navigator.clipboard.writeText(url).then(() => alert('已複製連結！可以發送給廠商了。')).catch(() => prompt('請手動複製網址：', url));
}
</script>
</body>
</html>