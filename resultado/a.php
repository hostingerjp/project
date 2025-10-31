<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Pagar DARJ — Pix & Código de Barras</title>
  <link rel="stylesheet" href="style.css" />
  <!-- qrcodejs (client-side QR rendering, se quiser) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <!-- JsBarcode: gera código de barras client-side -->
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
</head>
<body>
  <main class="container">
    <h1>Pagar DARJ</h1>

    <form id="darjForm">
      <label>Renavam: <input name="renavam" required value="149490399" /></label>
      <label>Ano: <input name="ano" required value="2024" /></label>
      <label>Cota: <input name="cota" required value="1" /></label>
      <label>Valor (use ponto): <input name="valor" required value="624.25" /></label>
      <label>Vencimento: <input name="vencimento" required value="26/01/2023" /></label>
      <div class="actions">
        <button type="submit">Gerar Pagamento</button>
      </div>
    </form>

    <section id="result" class="hidden">
      <h2>Resumo</h2>
      <div id="info"></div>

      <div class="grid">
        <div class="left">
          <h3>QR (servidor)</h3>
          <div id="qrcode-server"></div>
          <button id="downloadQrServer">Baixar QR (PNG)</button>
        </div>

        <div class="right">
          <h3>Pix (copia e cola)</h3>
          <textarea id="pixPayload" readonly rows="4"></textarea>
          <div class="btn-row">
            <button id="copyPayload">Copiar Payload</button>
            <button id="showClientQr">Gerar QR no cliente</button>
          </div>

          <h3 style="margin-top:14px">Boleto (simulado)</h3>
          <input id="boletoLine" readonly />
          <div id="barcodeWrap">
            <svg id="barcodeSvg"></svg>
          </div>
          <div class="btn-row">
            <button id="downloadBarcode">Baixar Código de Barras (PNG)</button>
          </div>
        </div>
      </div>

      <hr />
      <h3>Colar/colar um payload manual e gerar QR (opcional)</h3>
      <textarea id="pastePayload" placeholder="Cole payload aqui"></textarea>
      <div class="btn-row">
        <button id="genFromPaste">Gerar QR do que colei</button>
        <button id="downloadClientQr">Baixar QR Cliente (PNG)</button>
      </div>
      <div id="qrcode-client"></div>
    </section>
  </main>

  <script>
    const API = 'gerar_pix_darj.php'; // ajuste se necessário

    const form = document.getElementById('darjForm');
    const result = document.getElementById('result');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(form);
      const body = {
        renavam: formData.get('renavam'),
        ano: formData.get('ano'),
        cota: formData.get('cota'),
        valor: formData.get('valor'),
        vencimento: formData.get('vencimento')
      };

      const res = await fetch(API, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(body)
      });
      const data = await res.json();
      if (!data.success) return alert('Erro: ' + (data.error || 'falha'));

      // Show info
      document.getElementById('info').innerHTML = `
        <p><strong>Renavam:</strong> ${data.renavam}</p>
        <p><strong>Ano:</strong> ${data.ano}</p>
        <p><strong>Cota:</strong> ${data.cota}</p>
        <p><strong>Valor:</strong> R$ ${data.valor}</p>
        <p><strong>Vencimento:</strong> ${data.vencimento}</p>
        <p><strong>TXID:</strong> ${data.txid}</p>
      `;

      // QR do servidor (dataURL ou URL)
      const qServer = document.getElementById('qrcode-server');
      qServer.innerHTML = '';
      if (data.qrCodeDataURL) {
        const img = document.createElement('img');
        img.src = data.qrCodeDataURL;
        img.alt = 'QR Pix';
        img.style.maxWidth = '320px';
        qServer.appendChild(img);
      }

      // payload
      document.getElementById('pixPayload').value = data.pixPayload;

      // boleto line + barcode (client-side)
      document.getElementById('boletoLine').value = data.boletoLine;
      // Render barcode visually with JsBarcode
      try {
        JsBarcode("#barcodeSvg", data.boletoLine, {format:"CODE128", width:2, height:60, displayValue:true});
      } catch (err) { console.error(err) }

      result.classList.remove('hidden');

      // copy payload
      document.getElementById('copyPayload').onclick = async () => {
        await navigator.clipboard.writeText(data.pixCopy);
        alert('Payload copiado!');
      };

      // download server QR
      document.getElementById('downloadQrServer').onclick = () => {
        const img = document.querySelector('#qrcode-server img');
        if (!img) return alert('QR não disponível');
        const a = document.createElement('a');
        a.href = img.src;
        a.download = `pix_${data.txid}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();
      };

      // download barcode as PNG: convert SVG to canvas and download
      document.getElementById('downloadBarcode').onclick = async () => {
        const svg = document.getElementById('barcodeSvg');
        const serializer = new XMLSerializer();
        const svgStr = serializer.serializeToString(svg);
        const svgBlob = new Blob([svgStr], {type: 'image/svg+xml;charset=utf-8'});
        const url = URL.createObjectURL(svgBlob);
        const img = new Image();
        img.onload = () => {
          const canvas = document.createElement('canvas');
          canvas.width = img.width;
          canvas.height = img.height;
          const ctx = canvas.getContext('2d');
          ctx.fillStyle = 'white';
          ctx.fillRect(0,0,canvas.width,canvas.height);
          ctx.drawImage(img,0,0);
          const png = canvas.toDataURL('image/png');
          const a = document.createElement('a');
          a.href = png;
          a.download = `barcode_${data.txid}.png`;
          document.body.appendChild(a);
          a.click();
          a.remove();
          URL.revokeObjectURL(url);
        };
        img.src = url;
      };

      // show client QR button: generate QR in browser from payload
      document.getElementById('showClientQr').onclick = () => {
        const container = document.getElementById('qrcode-client');
        container.innerHTML = '';
        new QRCode(container, { text: data.pixPayload, width: 320, height: 320 });
      };
    });

    // functionality: generate QR from paste field and allow download
    document.getElementById('genFromPaste').onclick = () => {
      const text = document.getElementById('pastePayload').value.trim();
      if (!text) return alert('Cole um payload para gerar o QR');
      const c = document.getElementById('qrcode-client');
      c.innerHTML = '';
      new QRCode(c, { text, width: 320, height: 320 });
    };

    document.getElementById('downloadClientQr').onclick = () => {
      const canvas = document.querySelector('#qrcode-client canvas');
      if (!canvas) return alert('Gere o QR primeiro (usar Colar/gerar)');
      const dataUrl = canvas.toDataURL('image/png');
      const a = document.createElement('a');
      a.href = dataUrl;
      a.download = 'pix_client_qr.png';
      document.body.appendChild(a);
      a.click();
      a.remove();
    };
  </script>
</body>
</html>
