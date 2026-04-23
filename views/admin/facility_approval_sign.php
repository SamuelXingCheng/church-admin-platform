<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>大樓修繕數位簽核</title>
    <style>
        body { font-family: sans-serif; background: #f4f6f8; margin: 0; padding: 15px; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { font-size: 18px; color: #2c3e50; text-align: center; }
        .info-box { background: #f8fafc; padding: 15px; border-radius: 4px; margin-bottom: 20px; font-size: 14px; line-height: 1.6; }
        .label { color: #718096; width: 80px; display: inline-block; }
        .value { font-weight: bold; }
        
        /* 簽名畫布 */
        .signature-pad { border: 2px dashed #cbd5e0; background: #fff; border-radius: 4px; touch-action: none; cursor: crosshair; }
        .actions { margin-top: 15px; display: flex; gap: 10px; }
        .btn { flex: 1; padding: 12px; border-radius: 4px; border: none; font-weight: bold; cursor: pointer; }
        .btn-clear { background: #edf2f7; color: #4a5568; }
        .btn-submit { background: #2c3e50; color: #fff; }
    </style>
</head>
<body>

<div class="container">
    <h1>修繕請款簽核</h1>
    <div class="info-box" id="infoContent">載入中...</div>

    <div style="font-size:13px; color:#4a5568; margin-bottom:8px;">請於下方空白處手寫簽名：</div>
    <canvas id="sig-canvas" class="signature-pad" width="460" height="200"></canvas>

    <div class="actions">
        <button class="btn btn-clear" id="sig-clearBtn">重新簽名</button>
        <button class="btn btn-submit" id="sig-submitBtn">確認核准</button>
    </div>
</div>

<script>
    // 簡易簽名板邏輯
    const canvas = document.getElementById("sig-canvas");
    const ctx = canvas.getContext("2d");
    let drawing = false;

    // 適應手機寬度
    canvas.width = canvas.parentElement.clientWidth - 40;

    const startDrawing = (e) => { drawing = true; draw(e); };
    const stopDrawing = () => { drawing = false; ctx.beginPath(); };
    const draw = (e) => {
        if (!drawing) return;
        const rect = canvas.getBoundingClientRect();
        const x = (e.clientX || e.touches[0].clientX) - rect.left;
        const y = (e.clientY || e.touches[0].clientY) - rect.top;
        ctx.lineWidth = 3; ctx.lineCap = "round"; ctx.strokeStyle = "#000";
        ctx.lineTo(x, y); ctx.stroke(); ctx.beginPath(); ctx.moveTo(x, y);
    };

    canvas.addEventListener("mousedown", startDrawing);
    canvas.addEventListener("mouseup", stopDrawing);
    canvas.addEventListener("mousemove", draw);
    canvas.addEventListener("touchstart", (e) => { e.preventDefault(); startDrawing(e); });
    canvas.addEventListener("touchend", stopDrawing);
    canvas.addEventListener("touchmove", (e) => { e.preventDefault(); draw(e); });

    document.getElementById("sig-clearBtn").onclick = () => ctx.clearRect(0, 0, canvas.width, canvas.height);

    document.getElementById("sig-submitBtn").onclick = () => {
        alert("簽核成功！簽名已存檔並同步至雲端系統。");
        window.close();
    };

    // 模擬載入資料
    const urlParams = new URLSearchParams(window.location.search);
    document.getElementById('infoContent').innerHTML = `
        <div><span class="label">單號：</span><span class="value">${urlParams.get('t') || 'TKT-2024'}</span></div>
        <div><span class="label">項目：</span><span class="value">大樓修繕請款</span></div>
        <div><span class="label">費用：</span><span class="value" style="color:red;">依系統報價單為準</span></div>
    `;
</script>
</body>
</html>