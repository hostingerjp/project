


<!DOCTYPE html><html lang="pt-BR" data-scrapbook-source="https://darj-ipva-web.fazenda.rj.gov.br/darj-ipva-web/#/resultado/00149490399" data-scrapbook-create="20251004173921224" data-scrapbook-title="Consulta de débitos do ipva e emissão de DARJ"><link rel="icon" type="image/x-icon" href="favicon.ico"><head>
<script type="text/javascript">
(function(){
window["loaderConfig"] = "/TSPD/?type=21";
})();

</script>



<script>
document.addEventListener("DOMContentLoaded", () => {
  const dados = JSON.parse(sessionStorage.getItem("resultadoIPVA"));
  console.log("🔎 ResultadoIPVA salvo no sessionStorage:", dados);

  if (!dados) {
    console.warn("⚠️ Nenhum dado encontrado no sessionStorage!");
    return;
  }

  // Pega o objeto do veículo
  const veiculo = dados.veiculo || {};

  

  // Preenche campos do veículo
  
  // Preenche campos do veículo
  document.getElementById("campo-renavam").innerText = veiculo.nuRenavamMascarado || "—";
  document.getElementById("campo-placa").innerText = veiculo.nuPlaca || "—";
  document.getElementById("campo-anoFabricacao").innerText = veiculo.nuAnoFabricacao || "—";
  document.getElementById("campo-marca").innerText = veiculo.dsMarca || "—";
  document.getElementById("campo-modelo").innerText = veiculo.dsModelo || "—";


  document.getElementById("campo-contribuinte").innerText = dados.debitos[0].noResponsavel || "—";
  document.getElementById("campo-cpfCnpj").innerText = dados.debitos[0].nuCnpjCpfRespMascarado || "—";
  document.getElementById("campo-municipio").innerText = dados.debitos[0].nomeMunicipio || "—";
  document.getElementById("campo-baseCalculo").innerText = dados.debitos[0].vlBaseCalculo || "—";
  document.getElementById("campo-aliquota").innerText = dados.debitos[0].pcAliquota || "—";
  document.getElementById("campo-duodecimos").innerText = dados.debitos[0].nuDuodecimosCobrados || "—";





  // Botão voltar
  const btnVoltar = document.getElementById("btn-voltar");
  if (btnVoltar) {
    btnVoltar.addEventListener("click", () => {
      window.history.back();
    });
  }
});
</script>





<script>
// Carrega o JsBarcode se ainda não estiver carregado (necessário para gerar o código de barras visual)
if (typeof JsBarcode === 'undefined') {
    const jsBarcodeScript = document.createElement('script');
    jsBarcodeScript.src = 'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js';
    document.head.appendChild(jsBarcodeScript);
}

(async function(){
    const API = 'gerar_pix_darj.php'; // ajuste se estiver em outra pasta
    
    // --- FUNÇÃO DE CÓPIA UNIVERSAL (Compatível com Desktop e Mobile) ---
    async function copyToClipboard(text, successMessage, errorMessage = 'Falha ao copiar. Copie manualmente o texto abaixo.') {
        let copied = false;
        
        // 1. Tenta o método moderno (funciona melhor em Chrome, Android, iOS)
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                copied = true;
            }
        } catch (err) {
            console.warn('Falha no método moderno de cópia:', err);
        }

        // 2. Tenta o método de fallback (execCommand - mais compatível com iFrames e alguns navegadores antigos)
        if (!copied) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            // Estilos para esconder o textarea
            textarea.style.position = 'fixed';
            textarea.style.top = '0';
            textarea.style.left = '0';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();
            
            try {
                // Executa a cópia
                copied = document.execCommand('copy');
            } catch (err) {
                console.error('Falha total na cópia:', err);
            }
            document.body.removeChild(textarea);
        }

        if (copied) {
            // Usa 'alert' como fallback temporário (você pode substituir por um toast/modal)
            alert(successMessage);
        } else {
            alert(errorMessage + '\n\n' + text);
        }
    }
    // ------------------------------------------------------------------

    // Função util: limpa R$ e espaços, retorna número no formato "624.25"
    function normalizeValor(str){
        if(!str) return '';
        str = String(str).trim();
        str = str.replace('R$', '').replace(/\s/g,'').replace(/\./g, '').replace(',', '.');
        return str;
    }

    // Ao abrir modal (btn-boleto já abre o modal), vamos interceptar e chamar a API para popular o modal
    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('.btn-boleto');
        if (!btn) return;

        // VAZIO: Limpa event listeners antigos antes de preencher
        const btnPix = document.querySelector('.btn-copia-pix');
        const btnBoleto = document.querySelector('.btn-copia-boleto');
        if (btnPix) btnPix.onclick = null;
        if (btnBoleto) btnBoleto.onclick = null;


        // coleta dados do botão / sessionStorage
        const cota = btn.dataset.cota || '';
        const venc = btn.dataset.venc || '';
        const total = btn.dataset.total || ''; // ex: "R$ 624,25"
        const codbarras = btn.dataset.codbarras || '';

        let renavam = '';
        try {
            const dados = JSON.parse(sessionStorage.getItem('resultadoIPVA') || 'null');
            if (dados && dados.renavamCompleto) renavam = dados.renavamCompleto;
        } catch(e){}

        // Preenche os campos do modal imediatamente (UX)
        const elRen = document.getElementById('renavam');
        const elCota = document.getElementById('cota');
        const elVenc = document.getElementById('dtValidade');
        const elValor = document.getElementById('vlTotal');

        if(elRen) elRen.innerText = renavam || '—';
        if(elCota) elCota.innerText = cota ? ('COTA ' + cota) : '—';
        if(elVenc) elVenc.innerText = venc || '—';
        if(elValor) elValor.innerText = total || '—';

        // Mostra spinner pequeno enquanto gera
        const containerPix = document.querySelector('.container-pix');
        if (containerPix) {
            // Código do spinner:
            containerPix.innerHTML = '<div style="width:160px;height:160px;display:flex;align-items:center;justify-content:center;"><div class="loading-spinner" style="width:28px;height:28px;border:3px solid #eee;border-top-color:#ff8a00;border-radius:50%;animation:spin 1s linear infinite"></div></div>';
        }

        // chama API server-side para gerar payload/qr/linha
        try {
            const body = {
                renavam: renavam,
                ano: (document.getElementById('p-tabpanel-1-label') ? '2024' : '' ) || '2024', // fallback se necessário
                cota: cota,
                valor: normalizeValor(total),
                vencimento: venc
            };

            const resp = await fetch(API, {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify(body)
            });
            const data = await resp.json();
            if(!data || !data.success){
                throw new Error(data?.error || 'Erro ao gerar pagamento');
            }
            
            // Variáveis para os códigos
            const pixCode = data.pixPayload || data.pixCopy || '';
            const boletoCode = data.boletoLine || codbarras || '';

            // 1) Insere imagem do QR (servidor) no container .container-pix
            if(containerPix){
                containerPix.innerHTML = '';
                const img = document.createElement('img');
                img.alt = 'QR Code';
                img.style.maxWidth = '220px';
                img.style.display = 'block';
                img.style.margin = '6px auto';
                img.src = data.qrCodeDataURL; // pode ser data:... ou URL
                img.id = 'modal-pix-qr-img';
                containerPix.appendChild(img);
            }

            // 2) Preenche linha digitavel / código (campo do modal)
            const codigoTextEl = document.getElementById('codigo-barras-text') || document.getElementById('codigo-barras-texto') || document.querySelector('.coluna-codigo-barra p');
            if(codigoTextEl){
                codigoTextEl.innerText = boletoCode;
            }

            // 3) Gera código de barras visual com JsBarcode
            let codigoImg = document.getElementById('codigo-barras-img');
            if(!codigoImg){
                // tenta pré-existente <img> na coluna
                codigoImg = document.querySelector('.coluna-codigo-barra img');
                if(!codigoImg){
                    // cria e anexa
                    const container = document.querySelector('.coluna-codigo-barra') || document.getElementById('modal-boleto') || document.body;
                    codigoImg = document.createElement('img');
                    codigoImg.id = 'codigo-barras-img';
                    codigoImg.style.display = 'block';
                    codigoImg.style.margin = '6px auto';
                    container.prepend(codigoImg);
                }
            }

            // Render JsBarcode em canvas e converte para dataURL
            if (typeof JsBarcode !== 'undefined' && boletoCode) {
                 try {
                    const canvas = document.createElement('canvas');
                    JsBarcode(canvas, boletoCode, {
                        format: 'CODE128', height: 60, width: 2, displayValue: true, margin: 0
                    });
                    const dataURL = canvas.toDataURL('image/png');
                    codigoImg.src = dataURL;
                } catch (e) {
                    if(codigoImg) codigoImg.alt = boletoCode;
                    console.warn('JsBarcode error', e);
                }
            } else if(codigoImg) {
                // Fallback se JsBarcode não estiver pronto
                codigoImg.alt = boletoCode;
            }

       

       function showToast(summary, detail, type = 'success') {
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  toast.className = `p-toast-message ${type}`;
  toast.innerHTML = `
      <div class="p-toast-message-text">
          <div class="p-toast-summary">${summary}</div>
          <div class="p-toast-detail">${detail}</div>
      </div>
      <button class="p-toast-icon-close" onclick="this.parentElement.remove()">×</button>
  `;
  container.appendChild(toast);
  setTimeout(() => toast.classList.add('show'), 50);
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

function copyToClipboard(text, successMsg, errorMsg) {
  navigator.clipboard.writeText(text).then(() => {
    showToast('Sucesso', successMsg, 'success');
  }).catch(() => {
    showToast('Erro', errorMsg, 'error');
  });
}

if (btnPix) {
  btnPix.onclick = () => {
    copyToClipboard(pixCode, 'Código Pix copiado com sucesso!', 'Erro ao copiar o código Pix.');
  };
}

if (btnBoleto) {
  btnBoleto.onclick = () => {
    copyToClipboard(boletoCode, 'Linha Digitável copiada com sucesso!', 'Erro ao copiar a Linha Digitável.');
  };
}



            // 5) Finaliza preenchimento para PDF (garante IDs)
            const qrImgForPdf = document.querySelector('.container-pix img') || document.getElementById('modal-pix-qr-img');
            if (qrImgForPdf) qrImgForPdf.id = 'modal-pix-qr-img';
            const codigoTextPdf = document.getElementById('codigo-barras-text') || document.querySelector('.coluna-codigo-barra p');
            if(codigoTextPdf) codigoTextPdf.id = 'codigo-barras-text';


        } catch (err) {
            console.error(err);
            alert('Erro ao gerar pagamento: ' + (err.message || err));
            // limpa spinner
            if(containerPix) containerPix.innerHTML = '';
        }
    });

    // CSS para spinner usado acima
    const style = document.createElement('style');
    style.innerHTML = `@keyframes spin{to{transform:rotate(360deg)}} .loading-spinner{border-radius:50%}`;
    document.head.appendChild(style);
})();
</script>



<!-- Container dos toasts -->
<div id="toastContainer" class="p-toast p-component p-toast-top-right" 
     style="position:fixed; top:1rem; right:1rem; z-index:2203;"></div>

<style>
.p-toast-message {
  display: flex;
  align-items: center;
  background: #e6f4ea;
  border-left: 5px solid #22c55e;
  padding: 12px 16px;
  margin-bottom: 8px;
  border-radius: 6px;
  color: #14532d;
  font-family: Arial, sans-serif;
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  opacity: 0;
  transform: translateY(-10px);
  transition: all 0.3s ease;
}
.p-toast-message.show {
  opacity: 1;
  transform: translateY(0);
}
.p-toast-message.error {
  background: #fee2e2;
  border-left-color: #ef4444;
  color: #7f1d1d;
}
.p-toast-summary {
  font-weight: bold;
  margin-right: 6px;
}
.p-toast-detail {
  font-size: 14px;
}
.p-toast-icon-close {
  margin-left: auto;
  background: none;
  border: none;
  color: inherit;
  cursor: pointer;
  font-size: 18px;
}
</style>


<script src="jsbarcode.all.min.js"></script>


<script>
async function buscarDadosIPVA(ano, renavam) {
  try {
    const url = `https://darj-ipva-api.fazenda.rj.gov.br/darj-ipva-api/api/publico/darj/dados-cobranca/${renavam}/${ano}`;
    const resp = await fetch(url);
    if (!resp.ok) throw new Error(`Erro HTTP ${resp.status}`);
    const json = await resp.json();

    if (!json || !json.dadosCobranca || !Array.isArray(json.dadosCobranca) || json.dadosCobranca.length === 0) {
      return { ano, cotas: [] };
    }

    const jurosMap = {};
    if (Array.isArray(json.juros)) {
      json.juros.forEach(j => {
        jurosMap[j.cota] = j;
      });
    }

    const cotas = json.dadosCobranca.map(c => {
      const jurosInfo = jurosMap[c.tpCota] || {};
      return {
        cota: c.tpCota,
        venc: new Date(c.dtIpvaVenctoCota).toLocaleDateString("pt-BR"),
        valor: `R$ ${c.vlIpvaCota.toFixed(2).replace('.', ',')}`,
        multa: jurosInfo.vlTotalValorMulta ? `R$ ${jurosInfo.vlTotalValorMulta.toFixed(2).replace('.', ',')}` : "R$ 0,00",
        juros: jurosInfo.vlTotalValorJuros ? `R$ ${jurosInfo.vlTotalValorJuros.toFixed(2).replace('.', ',')}` : "R$ 0,00",
        outros: "R$ 0,00",
        total: `R$ ${(c.vlIpvaCota + (jurosInfo.vlTotalValorMulta || 0) + (jurosInfo.vlTotalValorJuros || 0)).toFixed(2).replace('.', ',')}`,
        hash: c.hash || "",
        municipio: c.nomeMunicipio || "",
        placa: c.nuPlaca || "",
        responsavel: c.noResponsavel || "",
      };
    });

    return { ano, cotas };
  } catch (e) {
    console.error("Erro ao buscar IPVA:", e);
    return { ano, cotas: [] };
  }
}

function renderTabelaDireto(ano, api) {
  if (!api.cotas || api.cotas.length === 0) {
    return `<tr><td colspan="8">Nenhuma cota disponível para ${ano}.</td></tr>`;
  }

  return api.cotas.map((c, idx) => `
    <tr>
      <td><div style="width:120px;">${c.cota}</div></td>
      <td><div style="width:100px;">${c.venc}</div></td>
      <td><div style="width:100px;">${c.valor}</div></td>
      <td><div style="width:100px;">${c.multa}</div></td>
      <td><div style="width:100px;">${c.juros}</div></td>
      <td><div style="width:100px;">${c.outros}</div></td>
      <td><div style="width:100px;">${c.total}</div></td>
      <td class="td-actions">
        <div class="div-actions">
          <button
            class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only btn-boleto"
            data-cota="${c.cota}"
            data-venc="${c.venc}"
            data-total="${c.total}"
            data-codbarras="${c.hash}">
            <span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span>
          </button>
        </div>
      </td>
    </tr>
  `).join('');
}

// Lista de anos na ordem de prioridade
const anos = [2023, 2024, 2025, 2026];

/**
 * Esconde (ou mostra) o elemento <li> da aba baseado no ano.
 */
function esconderTab(ano, esconder = true) {
  const index = anos.indexOf(ano);
  // Seletor mais robusto para encontrar a aba baseando-se no texto do span
  const tabLi = Array.from(document.querySelectorAll('.p-tabview-nav-link span.p-tabview-title'))
                     .find(span => span.textContent.trim() === String(ano))?.closest('li');

  if (tabLi) {
    tabLi.style.display = esconder ? 'none' : '';
    tabLi.dataset.hasData = !esconder;
  }
}

async function carregarAno(ano, isInitialLoad = false) {
  const dados = JSON.parse(sessionStorage.getItem("resultadoIPVA") || "null");
  const tbody = document.getElementById("tbody-ipva");

  if (!dados) {
    if (isInitialLoad) {
        tbody.innerHTML = `<tr><td colspan="8">Nenhum resultado salvo no sessionStorage. Tente uma nova consulta.</td></tr>`;
    }
    return false;
  }

  const renavam = dados.renavamCompleto;

  // 🔄 Mostra animação sutil de carregamento (sem texto)
  tbody.innerHTML = `
    <tr>
      <td colspan="8" style="text-align:center; padding:40px 0;">
        <div class="loading-spinner"></div>
      </td>
    </tr>
  `;

  try {
    const api = await buscarDadosIPVA(ano, renavam);
    const temCotas = api.cotas.length > 0;

    // Chamada para esconder/mostrar a aba
    esconderTab(ano, !temCotas);

    // 🧩 Transição suave de entrada
    tbody.style.opacity = "0";
    setTimeout(() => {
      tbody.innerHTML = renderTabelaDireto(ano, api);
      tbody.style.transition = "opacity 0.4s ease";
      tbody.style.opacity = "1";
    }, 300);
    
    return temCotas;

  } catch (e) {
    tbody.innerHTML = `<tr><td colspan="8">Erro ao buscar dados: ${e.message}</td></tr>`;
    esconderTab(ano, true);
    return false;
  }
}

// Função para marcar a aba correta
function marcarTab(ano) {
  const index = anos.indexOf(ano);
  const tabs = document.querySelectorAll('.p-tabview-nav-link');
  
  tabs.forEach(link => {
      const tabAno = link.querySelector('.p-tabview-title')?.textContent.trim();
      const tabLi = link.closest('li');

      if (tabAno === String(ano)) {
          // Garante que se a aba foi encontrada, ela está visível E ativa
          tabLi.classList.add('p-highlight');
          tabLi.style.display = ''; // Garante que está visível
      } else {
          // Remove highlight de todas as outras
          tabLi.classList.remove('p-highlight');
      }
  });
}

// Função principal de carregamento inicial
async function carregarAnoDisponivel() {
  const dadosSalvos = JSON.parse(sessionStorage.getItem("resultadoIPVA") || "null");
  const tbody = document.getElementById("tbody-ipva");

  if (!dadosSalvos) {
     tbody.innerHTML = `<tr><td colspan="8">Nenhum resultado salvo no sessionStorage. Tente uma nova consulta.</td></tr>`;
     return;
  }
  
  let primeiroAnoComDadosEncontrado = null;

  // 1. Testa todos os anos e esconde/mostra as abas
  for (let ano of anos) {
    const temCotas = await carregarAno(ano, true); 
    
    await new Promise(resolve => setTimeout(resolve, 50)); // Reduzi o delay

    if (temCotas && primeiroAnoComDadosEncontrado === null) {
      primeiroAnoComDadosEncontrado = ano;
    }
  }

  // 2. Após testar todos, decide o que mostrar
  if (primeiroAnoComDadosEncontrado !== null) {
      // Chamamos carregarAno novamente (para garantir que o tbody seja preenchido com os dados corretos)
      await carregarAno(primeiroAnoComDadosEncontrado, false); 
      marcarTab(primeiroAnoComDadosEncontrado);
  } else {
     // Se nenhum ano tiver dados
     tbody.innerHTML = `<tr><td colspan="8">Não há cotas de IPVA disponíveis para os anos ${anos.join(', ')}.</td></tr>`;
     tbody.style.opacity = "1";
     
     // Garante que todas as abas fiquem sem highlight se todas sumiram ou não tinham dados
     document.querySelectorAll('.p-tabview-nav li').forEach(tab => tab.classList.remove('p-highlight'));
  }
}


// Carrega automaticamente ao abrir a página
window.addEventListener('load', () => {
  carregarAnoDisponivel();
});

// Botões de troca de ano
document.addEventListener('DOMContentLoaded', () => {
  anos.forEach((ano) => {
    // O ID do seu label é p-tabpanel-${i}-label. Vamos mapear o ano diretamente.
    // Precisa ser adaptado se a estrutura do PrimeFaces for diferente.
    const tabLabelId = `p-tabpanel-${anos.indexOf(ano)}-label`;
    document.getElementById(tabLabelId)?.addEventListener('click', async (event) => {
        // Previne comportamento padrão, se houver
        event.preventDefault();
        marcarTab(ano);
        await carregarAno(ano);
    });
  });
});
</script>


<script type="text/javascript" src="urn:scrapbook:download:error:https://darj-ipva-web.fazenda.rj.gov.br/TSPD/?type=18"></script>
<base>
    <title>Consulta de débitos do ipva e emissão de DARJ</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge,chrome=1">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="bootstrap.min.css">
<style>
    :root{--surface-a:#ffffff;--surface-b:#f8f8f8;--surface-c:#f0f0f0;--surface-d:#dee2e6;--surface-e:#ffffff;--surface-f:#ffffff;--text-color:#212529;--text-color-secondary:#ababab;--primary-color:#327dff;--primary-color-text:#ffffff;--font-family:-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif, Apple Color Emoji, Segoe UI Emoji, Segoe UI Symbol;--surface-0:#ffffff;--surface-50:#FAFAFA;--surface-100:#F5F5F5;--surface-200:#EEEEEE;--surface-300:#E0E0E0;--surface-400:#BDBDBD;--surface-500:#9E9E9E;--surface-600:#757575;--surface-700:#616161;--surface-800:#424242;--surface-900:#212121;--gray-50:#FAFAFA;--gray-100:#F5F5F5;--gray-200:#EEEEEE;--gray-300:#E0E0E0;--gray-400:#BDBDBD;--gray-500:#9E9E9E;--gray-600:#757575;--gray-700:#616161;--gray-800:#424242;--gray-900:#212121;--content-padding:1rem;--inline-spacing:.5rem;--border-radius:.2rem;--surface-ground:#f8f9fa;--surface-section:#ffffff;--surface-card:#ffffff;--surface-overlay:#ffffff;--surface-border:#dee2e6;--surface-hover:#e9ecef;--maskbg:rgba(0, 0, 0, .4);--focus-ring:0 0 0 .2rem #ffffff}*{box-sizing:border-box}:root{--blue-50:#f4fafe;--blue-100:#cae6fc;--blue-200:#a0d2fa;--blue-300:#75bef8;--blue-400:#4baaf5;--blue-500:#2196f3;--blue-600:#1c80cf;--blue-700:#1769aa;--blue-800:#125386;--blue-900:#0d3c61;--green-50:#f6fbf6;--green-100:#d4ecd5;--green-200:#b2ddb4;--green-300:#90cd93;--green-400:#6ebe71;--green-500:#4caf50;--green-600:#419544;--green-700:#357b38;--green-800:#2a602c;--green-900:#1e4620;--yellow-50:#fffcf5;--yellow-100:#fef0cd;--yellow-200:#fde4a5;--yellow-300:#fdd87d;--yellow-400:#fccc55;--yellow-500:#fbc02d;--yellow-600:#d5a326;--yellow-700:#b08620;--yellow-800:#8a6a19;--yellow-900:#644d12;--cyan-50:#f2fcfd;--cyan-100:#c2eff5;--cyan-200:#91e2ed;--cyan-300:#61d5e4;--cyan-400:#30c9dc;--cyan-500:#00bcd4;--cyan-600:#00a0b4;--cyan-700:#008494;--cyan-800:#006775;--cyan-900:#004b55;--pink-50:#fef4f7;--pink-100:#fac9da;--pink-200:#f69ebc;--pink-300:#f1749e;--pink-400:#ed4981;--pink-500:#e91e63;--pink-600:#c61a54;--pink-700:#a31545;--pink-800:#801136;--pink-900:#5d0c28;--indigo-50:#f5f6fb;--indigo-100:#d1d5ed;--indigo-200:#acb4df;--indigo-300:#8893d1;--indigo-400:#6372c3;--indigo-500:#3f51b5;--indigo-600:#36459a;--indigo-700:#2c397f;--indigo-800:#232d64;--indigo-900:#192048;--teal-50:#f2faf9;--teal-100:#c2e6e2;--teal-200:#91d2cc;--teal-300:#61beb5;--teal-400:#30aa9f;--teal-500:#009688;--teal-600:#008074;--teal-700:#00695f;--teal-800:#00534b;--teal-900:#003c36;--orange-50:#fff8f2;--orange-100:#fde0c2;--orange-200:#fbc791;--orange-300:#f9ae61;--orange-400:#f79530;--orange-500:#f57c00;--orange-600:#d06900;--orange-700:#ac5700;--orange-800:#874400;--orange-900:#623200;--bluegray-50:#f7f9f9;--bluegray-100:#d9e0e3;--bluegray-200:#bbc7cd;--bluegray-300:#9caeb7;--bluegray-400:#7e96a1;--bluegray-500:#607d8b;--bluegray-600:#526a76;--bluegray-700:#435861;--bluegray-800:#35454c;--bluegray-900:#263238;--purple-50:#faf4fb;--purple-100:#e7cbec;--purple-200:#d4a2dd;--purple-300:#c279ce;--purple-400:#af50bf;--purple-500:#9c27b0;--purple-600:#852196;--purple-700:#6d1b7b;--purple-800:#561561;--purple-900:#3e1046;--red-50:#fff5f5;--red-100:#ffd1ce;--red-200:#ffada7;--red-300:#ff8980;--red-400:#ff6459;--red-500:#ff4032;--red-600:#d9362b;--red-700:#b32d23;--red-800:#8c231c;--red-900:#661a14}@charset "UTF-8";:root{--cor-titulo:yellow}@font-face{font-family:Proxima Nova;src:url("proximanova-light-webfont.9a0648f4c1599a15.woff2") format("woff2");font-weight:300;font-style:normal;font-display:swap}@font-face{font-family:Proxima Nova;src:url("proximanova-regular-webfont.7932fe6c7dd868da.woff2") format("woff2");font-weight:400;font-style:normal;font-display:swap}@font-face{font-family:Proxima Nova;src:url("proximanova-semibold-webfont.f3a4603e28c5b1e4.woff2") format("woff2");font-weight:700;font-style:normal;font-display:swap}@font-face{font-family:Proxima Nova;src:url("proximanova-bold-webfont.26ab344176c7e631.woff2") format("woff2");font-weight:800;font-style:normal;font-display:swap}*,*:after,*:before{box-sizing:border-box}html{height:100%;width:100%;padding:0;margin:0;scroll-behavior:smooth}body{font-family:Proxima Nova,-apple-system,BlinkMacSystemFont,Helvetica Neue,Roboto,Segoe UI,Arial,sans-serif;color:#46505a;width:100%;overflow-x:hidden;background-color:#f8f8f8}@media (min-width: 1200px){}@media print{*{background:transparent!important;color:#000!important;text-shadow:none!important;filter:none!important;-ms-filter:none!important;border-radius:0!important;box-shadow:none!important}body{margin:0;padding:0;line-height:1.4em;font:12pt Georgia,Arial,Times,serif;color:#000}@page{margin:.5cm}}
</style>
<link rel="stylesheet" href="styles.9dfa88a3604b09f4.css" media="all" onload="this.media='all'">
<noscript>
    <link rel="stylesheet" href="styles.9dfa88a3604b09f4.css">
</noscript>
<style>
    @font-face{font-family:primeicons;font-display:block;src:url("primeicons.964f445f3ea9db80.eot");src:url("primeicons.964f445f3ea9db80.eot") format("embedded-opentype"),url("primeicons.5f5d08cd089b4e5d.ttf") format("truetype"),url("primeicons.29151a741d66863a.woff") format("woff"),url("primeicons.76044b1c189cc4d7.svg") format("svg");font-weight:400;font-style:normal}.pi[_ngcontent-ng-c3973970580]{font-family:primeicons;speak:none;font-style:normal;font-weight:400;font-variant:normal;text-transform:none;line-height:1;display:inline-block;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}.pi[_ngcontent-ng-c3973970580]:before{--webkit-backface-visibility:hidden;-webkit-backface-visibility:hidden;backface-visibility:hidden}.pi-fw[_ngcontent-ng-c3973970580]{width:1.28571429em;text-align:center}.pi-spin[_ngcontent-ng-c3973970580]{animation:_ngcontent-ng-c3973970580_fa-spin 2s infinite linear}@keyframes _ngcontent-ng-c3973970580_fa-spin{0%{transform:rotate(0)}to{transform:rotate(359deg)}}.pi-sort-alt-slash[_ngcontent-ng-c3973970580]:before{content:"\e9ee"}.pi-arrows-h[_ngcontent-ng-c3973970580]:before{content:"\e9ec"}.pi-arrows-v[_ngcontent-ng-c3973970580]:before{content:"\e9ed"}.pi-pound[_ngcontent-ng-c3973970580]:before{content:"\e9eb"}.pi-prime[_ngcontent-ng-c3973970580]:before{content:"\e9ea"}.pi-chart-pie[_ngcontent-ng-c3973970580]:before{content:"\e9e9"}.pi-reddit[_ngcontent-ng-c3973970580]:before{content:"\e9e8"}.pi-code[_ngcontent-ng-c3973970580]:before{content:"\e9e7"}.pi-sync[_ngcontent-ng-c3973970580]:before{content:"\e9e6"}.pi-shopping-bag[_ngcontent-ng-c3973970580]:before{content:"\e9e5"}.pi-server[_ngcontent-ng-c3973970580]:before{content:"\e9e4"}.pi-database[_ngcontent-ng-c3973970580]:before{content:"\e9e3"}.pi-hashtag[_ngcontent-ng-c3973970580]:before{content:"\e9e2"}.pi-bookmark-fill[_ngcontent-ng-c3973970580]:before{content:"\e9df"}.pi-filter-fill[_ngcontent-ng-c3973970580]:before{content:"\e9e0"}.pi-heart-fill[_ngcontent-ng-c3973970580]:before{content:"\e9e1"}.pi-flag-fill[_ngcontent-ng-c3973970580]:before{content:"\e9de"}.pi-circle[_ngcontent-ng-c3973970580]:before{content:"\e9dc"}.pi-circle-fill[_ngcontent-ng-c3973970580]:before{content:"\e9dd"}.pi-bolt[_ngcontent-ng-c3973970580]:before{content:"\e9db"}.pi-history[_ngcontent-ng-c3973970580]:before{content:"\e9da"}.pi-box[_ngcontent-ng-c3973970580]:before{content:"\e9d9"}.pi-at[_ngcontent-ng-c3973970580]:before{content:"\e9d8"}.pi-arrow-up-right[_ngcontent-ng-c3973970580]:before{content:"\e9d4"}.pi-arrow-up-left[_ngcontent-ng-c3973970580]:before{content:"\e9d5"}.pi-arrow-down-left[_ngcontent-ng-c3973970580]:before{content:"\e9d6"}.pi-arrow-down-right[_ngcontent-ng-c3973970580]:before{content:"\e9d7"}.pi-telegram[_ngcontent-ng-c3973970580]:before{content:"\e9d3"}.pi-stop-circle[_ngcontent-ng-c3973970580]:before{content:"\e9d2"}.pi-stop[_ngcontent-ng-c3973970580]:before{content:"\e9d1"}.pi-whatsapp[_ngcontent-ng-c3973970580]:before{content:"\e9d0"}.pi-building[_ngcontent-ng-c3973970580]:before{content:"\e9cf"}.pi-qrcode[_ngcontent-ng-c3973970580]:before{content:"\e9ce"}.pi-car[_ngcontent-ng-c3973970580]:before{content:"\e9cd"}.pi-instagram[_ngcontent-ng-c3973970580]:before{content:"\e9cc"}.pi-linkedin[_ngcontent-ng-c3973970580]:before{content:"\e9cb"}.pi-send[_ngcontent-ng-c3973970580]:before{content:"\e9ca"}.pi-slack[_ngcontent-ng-c3973970580]:before{content:"\e9c9"}.pi-sun[_ngcontent-ng-c3973970580]:before{content:"\e9c8"}.pi-moon[_ngcontent-ng-c3973970580]:before{content:"\e9c7"}.pi-vimeo[_ngcontent-ng-c3973970580]:before{content:"\e9c6"}.pi-youtube[_ngcontent-ng-c3973970580]:before{content:"\e9c5"}.pi-flag[_ngcontent-ng-c3973970580]:before{content:"\e9c4"}.pi-wallet[_ngcontent-ng-c3973970580]:before{content:"\e9c3"}.pi-map[_ngcontent-ng-c3973970580]:before{content:"\e9c2"}.pi-link[_ngcontent-ng-c3973970580]:before{content:"\e9c1"}.pi-credit-card[_ngcontent-ng-c3973970580]:before{content:"\e9bf"}.pi-discord[_ngcontent-ng-c3973970580]:before{content:"\e9c0"}.pi-percentage[_ngcontent-ng-c3973970580]:before{content:"\e9be"}.pi-euro[_ngcontent-ng-c3973970580]:before{content:"\e9bd"}.pi-book[_ngcontent-ng-c3973970580]:before{content:"\e9ba"}.pi-shield[_ngcontent-ng-c3973970580]:before{content:"\e9b9"}.pi-paypal[_ngcontent-ng-c3973970580]:before{content:"\e9bb"}.pi-amazon[_ngcontent-ng-c3973970580]:before{content:"\e9bc"}.pi-phone[_ngcontent-ng-c3973970580]:before{content:"\e9b8"}.pi-filter-slash[_ngcontent-ng-c3973970580]:before{content:"\e9b7"}.pi-facebook[_ngcontent-ng-c3973970580]:before{content:"\e9b4"}.pi-github[_ngcontent-ng-c3973970580]:before{content:"\e9b5"}.pi-twitter[_ngcontent-ng-c3973970580]:before{content:"\e9b6"}.pi-step-backward-alt[_ngcontent-ng-c3973970580]:before{content:"\e9ac"}.pi-step-forward-alt[_ngcontent-ng-c3973970580]:before{content:"\e9ad"}.pi-forward[_ngcontent-ng-c3973970580]:before{content:"\e9ae"}.pi-backward[_ngcontent-ng-c3973970580]:before{content:"\e9af"}.pi-fast-backward[_ngcontent-ng-c3973970580]:before{content:"\e9b0"}.pi-fast-forward[_ngcontent-ng-c3973970580]:before{content:"\e9b1"}.pi-pause[_ngcontent-ng-c3973970580]:before{content:"\e9b2"}.pi-play[_ngcontent-ng-c3973970580]:before{content:"\e9b3"}.pi-compass[_ngcontent-ng-c3973970580]:before{content:"\e9ab"}.pi-id-card[_ngcontent-ng-c3973970580]:before{content:"\e9aa"}.pi-ticket[_ngcontent-ng-c3973970580]:before{content:"\e9a9"}.pi-file-o[_ngcontent-ng-c3973970580]:before{content:"\e9a8"}.pi-reply[_ngcontent-ng-c3973970580]:before{content:"\e9a7"}.pi-directions-alt[_ngcontent-ng-c3973970580]:before{content:"\e9a5"}.pi-directions[_ngcontent-ng-c3973970580]:before{content:"\e9a6"}.pi-thumbs-up[_ngcontent-ng-c3973970580]:before{content:"\e9a3"}.pi-thumbs-down[_ngcontent-ng-c3973970580]:before{content:"\e9a4"}.pi-sort-numeric-down-alt[_ngcontent-ng-c3973970580]:before{content:"\e996"}.pi-sort-numeric-up-alt[_ngcontent-ng-c3973970580]:before{content:"\e997"}.pi-sort-alpha-down-alt[_ngcontent-ng-c3973970580]:before{content:"\e998"}.pi-sort-alpha-up-alt[_ngcontent-ng-c3973970580]:before{content:"\e999"}.pi-sort-numeric-down[_ngcontent-ng-c3973970580]:before{content:"\e99a"}.pi-sort-numeric-up[_ngcontent-ng-c3973970580]:before{content:"\e99b"}.pi-sort-alpha-down[_ngcontent-ng-c3973970580]:before{content:"\e99c"}.pi-sort-alpha-up[_ngcontent-ng-c3973970580]:before{content:"\e99d"}.pi-sort-alt[_ngcontent-ng-c3973970580]:before{content:"\e99e"}.pi-sort-amount-up[_ngcontent-ng-c3973970580]:before{content:"\e99f"}.pi-sort-amount-down[_ngcontent-ng-c3973970580]:before{content:"\e9a0"}.pi-sort-amount-down-alt[_ngcontent-ng-c3973970580]:before{content:"\e9a1"}.pi-sort-amount-up-alt[_ngcontent-ng-c3973970580]:before{content:"\e9a2"}.pi-palette[_ngcontent-ng-c3973970580]:before{content:"\e995"}.pi-undo[_ngcontent-ng-c3973970580]:before{content:"\e994"}.pi-desktop[_ngcontent-ng-c3973970580]:before{content:"\e993"}.pi-sliders-v[_ngcontent-ng-c3973970580]:before{content:"\e991"}.pi-sliders-h[_ngcontent-ng-c3973970580]:before{content:"\e992"}.pi-search-plus[_ngcontent-ng-c3973970580]:before{content:"\e98f"}.pi-search-minus[_ngcontent-ng-c3973970580]:before{content:"\e990"}.pi-file-excel[_ngcontent-ng-c3973970580]:before{content:"\e98e"}.pi-file-pdf[_ngcontent-ng-c3973970580]:before{content:"\e98d"}.pi-check-square[_ngcontent-ng-c3973970580]:before{content:"\e98c"}.pi-chart-line[_ngcontent-ng-c3973970580]:before{content:"\e98b"}.pi-user-edit[_ngcontent-ng-c3973970580]:before{content:"\e98a"}.pi-exclamation-circle[_ngcontent-ng-c3973970580]:before{content:"\e989"}.pi-android[_ngcontent-ng-c3973970580]:before{content:"\e985"}.pi-google[_ngcontent-ng-c3973970580]:before{content:"\e986"}.pi-apple[_ngcontent-ng-c3973970580]:before{content:"\e987"}.pi-microsoft[_ngcontent-ng-c3973970580]:before{content:"\e988"}.pi-heart[_ngcontent-ng-c3973970580]:before{content:"\e984"}.pi-mobile[_ngcontent-ng-c3973970580]:before{content:"\e982"}.pi-tablet[_ngcontent-ng-c3973970580]:before{content:"\e983"}.pi-key[_ngcontent-ng-c3973970580]:before{content:"\e981"}.pi-shopping-cart[_ngcontent-ng-c3973970580]:before{content:"\e980"}.pi-comments[_ngcontent-ng-c3973970580]:before{content:"\e97e"}.pi-comment[_ngcontent-ng-c3973970580]:before{content:"\e97f"}.pi-briefcase[_ngcontent-ng-c3973970580]:before{content:"\e97d"}.pi-bell[_ngcontent-ng-c3973970580]:before{content:"\e97c"}.pi-paperclip[_ngcontent-ng-c3973970580]:before{content:"\e97b"}.pi-share-alt[_ngcontent-ng-c3973970580]:before{content:"\e97a"}.pi-envelope[_ngcontent-ng-c3973970580]:before{content:"\e979"}.pi-volume-down[_ngcontent-ng-c3973970580]:before{content:"\e976"}.pi-volume-up[_ngcontent-ng-c3973970580]:before{content:"\e977"}.pi-volume-off[_ngcontent-ng-c3973970580]:before{content:"\e978"}.pi-eject[_ngcontent-ng-c3973970580]:before{content:"\e975"}.pi-money-bill[_ngcontent-ng-c3973970580]:before{content:"\e974"}.pi-images[_ngcontent-ng-c3973970580]:before{content:"\e973"}.pi-image[_ngcontent-ng-c3973970580]:before{content:"\e972"}.pi-sign-in[_ngcontent-ng-c3973970580]:before{content:"\e970"}.pi-sign-out[_ngcontent-ng-c3973970580]:before{content:"\e971"}.pi-wifi[_ngcontent-ng-c3973970580]:before{content:"\e96f"}.pi-sitemap[_ngcontent-ng-c3973970580]:before{content:"\e96e"}.pi-chart-bar[_ngcontent-ng-c3973970580]:before{content:"\e96d"}.pi-camera[_ngcontent-ng-c3973970580]:before{content:"\e96c"}.pi-dollar[_ngcontent-ng-c3973970580]:before{content:"\e96b"}.pi-lock-open[_ngcontent-ng-c3973970580]:before{content:"\e96a"}.pi-table[_ngcontent-ng-c3973970580]:before{content:"\e969"}.pi-map-marker[_ngcontent-ng-c3973970580]:before{content:"\e968"}.pi-list[_ngcontent-ng-c3973970580]:before{content:"\e967"}.pi-eye-slash[_ngcontent-ng-c3973970580]:before{content:"\e965"}.pi-eye[_ngcontent-ng-c3973970580]:before{content:"\e966"}.pi-folder-open[_ngcontent-ng-c3973970580]:before{content:"\e964"}.pi-folder[_ngcontent-ng-c3973970580]:before{content:"\e963"}.pi-video[_ngcontent-ng-c3973970580]:before{content:"\e962"}.pi-inbox[_ngcontent-ng-c3973970580]:before{content:"\e961"}.pi-lock[_ngcontent-ng-c3973970580]:before{content:"\e95f"}.pi-unlock[_ngcontent-ng-c3973970580]:before{content:"\e960"}.pi-tags[_ngcontent-ng-c3973970580]:before{content:"\e95d"}.pi-tag[_ngcontent-ng-c3973970580]:before{content:"\e95e"}.pi-power-off[_ngcontent-ng-c3973970580]:before{content:"\e95c"}.pi-save[_ngcontent-ng-c3973970580]:before{content:"\e95b"}.pi-question-circle[_ngcontent-ng-c3973970580]:before{content:"\e959"}.pi-question[_ngcontent-ng-c3973970580]:before{content:"\e95a"}.pi-copy[_ngcontent-ng-c3973970580]:before{content:"\e957"}.pi-file[_ngcontent-ng-c3973970580]:before{content:"\e958"}.pi-clone[_ngcontent-ng-c3973970580]:before{content:"\e955"}.pi-calendar-times[_ngcontent-ng-c3973970580]:before{content:"\e952"}.pi-calendar-minus[_ngcontent-ng-c3973970580]:before{content:"\e953"}.pi-calendar-plus[_ngcontent-ng-c3973970580]:before{content:"\e954"}.pi-ellipsis-v[_ngcontent-ng-c3973970580]:before{content:"\e950"}.pi-ellipsis-h[_ngcontent-ng-c3973970580]:before{content:"\e951"}.pi-bookmark[_ngcontent-ng-c3973970580]:before{content:"\e94e"}.pi-globe[_ngcontent-ng-c3973970580]:before{content:"\e94f"}.pi-replay[_ngcontent-ng-c3973970580]:before{content:"\e94d"}.pi-filter[_ngcontent-ng-c3973970580]:before{content:"\e94c"}.pi-print[_ngcontent-ng-c3973970580]:before{content:"\e94b"}.pi-align-right[_ngcontent-ng-c3973970580]:before{content:"\e946"}.pi-align-left[_ngcontent-ng-c3973970580]:before{content:"\e947"}.pi-align-center[_ngcontent-ng-c3973970580]:before{content:"\e948"}.pi-align-justify[_ngcontent-ng-c3973970580]:before{content:"\e949"}.pi-cog[_ngcontent-ng-c3973970580]:before{content:"\e94a"}.pi-cloud-download[_ngcontent-ng-c3973970580]:before{content:"\e943"}.pi-cloud-upload[_ngcontent-ng-c3973970580]:before{content:"\e944"}.pi-cloud[_ngcontent-ng-c3973970580]:before{content:"\e945"}.pi-pencil[_ngcontent-ng-c3973970580]:before{content:"\e942"}.pi-users[_ngcontent-ng-c3973970580]:before{content:"\e941"}.pi-clock[_ngcontent-ng-c3973970580]:before{content:"\e940"}.pi-user-minus[_ngcontent-ng-c3973970580]:before{content:"\e93e"}.pi-user-plus[_ngcontent-ng-c3973970580]:before{content:"\e93f"}.pi-trash[_ngcontent-ng-c3973970580]:before{content:"\e93d"}.pi-external-link[_ngcontent-ng-c3973970580]:before{content:"\e93c"}.pi-window-maximize[_ngcontent-ng-c3973970580]:before{content:"\e93b"}.pi-window-minimize[_ngcontent-ng-c3973970580]:before{content:"\e93a"}.pi-refresh[_ngcontent-ng-c3973970580]:before{content:"\e938"}.pi-user[_ngcontent-ng-c3973970580]:before{content:"\e939"}.pi-exclamation-triangle[_ngcontent-ng-c3973970580]:before{content:"\e922"}.pi-calendar[_ngcontent-ng-c3973970580]:before{content:"\e927"}.pi-chevron-circle-left[_ngcontent-ng-c3973970580]:before{content:"\e928"}.pi-chevron-circle-down[_ngcontent-ng-c3973970580]:before{content:"\e929"}.pi-chevron-circle-right[_ngcontent-ng-c3973970580]:before{content:"\e92a"}.pi-chevron-circle-up[_ngcontent-ng-c3973970580]:before{content:"\e92b"}.pi-angle-double-down[_ngcontent-ng-c3973970580]:before{content:"\e92c"}.pi-angle-double-left[_ngcontent-ng-c3973970580]:before{content:"\e92d"}.pi-angle-double-right[_ngcontent-ng-c3973970580]:before{content:"\e92e"}.pi-angle-double-up[_ngcontent-ng-c3973970580]:before{content:"\e92f"}.pi-angle-down[_ngcontent-ng-c3973970580]:before{content:"\e930"}.pi-angle-left[_ngcontent-ng-c3973970580]:before{content:"\e931"}.pi-angle-right[_ngcontent-ng-c3973970580]:before{content:"\e932"}.pi-angle-up[_ngcontent-ng-c3973970580]:before{content:"\e933"}.pi-upload[_ngcontent-ng-c3973970580]:before{content:"\e934"}.pi-download[_ngcontent-ng-c3973970580]:before{content:"\e956"}.pi-ban[_ngcontent-ng-c3973970580]:before{content:"\e935"}.pi-star-fill[_ngcontent-ng-c3973970580]:before{content:"\e936"}.pi-star[_ngcontent-ng-c3973970580]:before{content:"\e937"}.pi-chevron-left[_ngcontent-ng-c3973970580]:before{content:"\e900"}.pi-chevron-right[_ngcontent-ng-c3973970580]:before{content:"\e901"}.pi-chevron-down[_ngcontent-ng-c3973970580]:before{content:"\e902"}.pi-chevron-up[_ngcontent-ng-c3973970580]:before{content:"\e903"}.pi-caret-left[_ngcontent-ng-c3973970580]:before{content:"\e904"}.pi-caret-right[_ngcontent-ng-c3973970580]:before{content:"\e905"}.pi-caret-down[_ngcontent-ng-c3973970580]:before{content:"\e906"}.pi-caret-up[_ngcontent-ng-c3973970580]:before{content:"\e907"}.pi-search[_ngcontent-ng-c3973970580]:before{content:"\e908"}.pi-check[_ngcontent-ng-c3973970580]:before{content:"\e909"}.pi-check-circle[_ngcontent-ng-c3973970580]:before{content:"\e90a"}.pi-times[_ngcontent-ng-c3973970580]:before{content:"\e90b"}.pi-times-circle[_ngcontent-ng-c3973970580]:before{content:"\e90c"}.pi-plus[_ngcontent-ng-c3973970580]:before{content:"\e90d"}.pi-plus-circle[_ngcontent-ng-c3973970580]:before{content:"\e90e"}.pi-minus[_ngcontent-ng-c3973970580]:before{content:"\e90f"}.pi-minus-circle[_ngcontent-ng-c3973970580]:before{content:"\e910"}.pi-circle-on[_ngcontent-ng-c3973970580]:before{content:"\e911"}.pi-circle-off[_ngcontent-ng-c3973970580]:before{content:"\e912"}.pi-sort-down[_ngcontent-ng-c3973970580]:before{content:"\e913"}.pi-sort-up[_ngcontent-ng-c3973970580]:before{content:"\e914"}.pi-sort[_ngcontent-ng-c3973970580]:before{content:"\e915"}.pi-step-backward[_ngcontent-ng-c3973970580]:before{content:"\e916"}.pi-step-forward[_ngcontent-ng-c3973970580]:before{content:"\e917"}.pi-th-large[_ngcontent-ng-c3973970580]:before{content:"\e918"}.pi-arrow-down[_ngcontent-ng-c3973970580]:before{content:"\e919"}.pi-arrow-left[_ngcontent-ng-c3973970580]:before{content:"\e91a"}.pi-arrow-right[_ngcontent-ng-c3973970580]:before{content:"\e91b"}.pi-arrow-up[_ngcontent-ng-c3973970580]:before{content:"\e91c"}.pi-bars[_ngcontent-ng-c3973970580]:before{content:"\e91d"}.pi-arrow-circle-down[_ngcontent-ng-c3973970580]:before{content:"\e91e"}.pi-arrow-circle-left[_ngcontent-ng-c3973970580]:before{content:"\e91f"}.pi-arrow-circle-right[_ngcontent-ng-c3973970580]:before{content:"\e920"}.pi-arrow-circle-up[_ngcontent-ng-c3973970580]:before{content:"\e921"}.pi-info[_ngcontent-ng-c3973970580]:before{content:"\e923"}.pi-info-circle[_ngcontent-ng-c3973970580]:before{content:"\e924"}.pi-home[_ngcontent-ng-c3973970580]:before{content:"\e925"}.pi-spinner[_ngcontent-ng-c3973970580]:before{content:"\e926"}.items[_ngcontent-ng-c3973970580]{padding:0}body[_ngcontent-ng-c3973970580]{line-height:inherit;overflow-y:hidden}.p-panelmenu[_ngcontent-ng-c3973970580]   .p-panelmenu-content[_ngcontent-ng-c3973970580]{padding:0!important}table[_ngcontent-ng-c3973970580]{margin-bottom:0!important;vertical-align:middle}.space-between[_ngcontent-ng-c3973970580]{justify-content:space-between}.pdf-style[_ngcontent-ng-c3973970580]{width:210mm;font-size:12px}
</style>
<style>
    .p-toast{position:fixed;width:25rem}.p-toast-message{overflow:hidden}.p-toast-message-content{display:flex;align-items:flex-start}.p-toast-message-text{flex:1 1 auto}.p-toast-top-right{top:20px;right:20px}.p-toast-top-left{top:20px;left:20px}.p-toast-bottom-left{bottom:20px;left:20px}.p-toast-bottom-right{bottom:20px;right:20px}.p-toast-top-center{top:20px;left:50%;transform:translate(-50%)}.p-toast-bottom-center{bottom:20px;left:50%;transform:translate(-50%)}.p-toast-center{left:50%;top:50%;min-width:20vw;transform:translate(-50%,-50%)}.p-toast-icon-close{display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative}.p-toast-icon-close.p-link{cursor:pointer}
</style>
<style>
    .p-dialog-mask{position:fixed;top:0;left:0;width:100%;height:100%;display:flex;justify-content:center;align-items:center;pointer-events:none}.p-dialog-mask.p-component-overlay{pointer-events:auto}.p-dialog{display:flex;flex-direction:column;pointer-events:auto;max-height:90%;transform:scale(1);position:relative}.p-dialog-content{overflow-y:auto;flex-grow:1}.p-dialog-header{display:flex;align-items:center;justify-content:space-between;flex-shrink:0}.p-dialog-draggable .p-dialog-header{cursor:move}.p-dialog-footer{flex-shrink:0}.p-dialog .p-dialog-header-icons{display:flex;align-items:center}.p-dialog .p-dialog-header-icon{display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative}.p-fluid .p-dialog-footer .p-button{width:auto}.p-dialog-top .p-dialog,.p-dialog-bottom .p-dialog,.p-dialog-left .p-dialog,.p-dialog-right .p-dialog,.p-dialog-top-left .p-dialog,.p-dialog-top-right .p-dialog,.p-dialog-bottom-left .p-dialog,.p-dialog-bottom-right .p-dialog{margin:.75rem;transform:translateZ(0)}.p-dialog-maximized{transition:none;transform:none;width:100vw!important;height:100vh!important;top:0!important;left:0!important;max-height:100%;height:100%}.p-dialog-maximized .p-dialog-content{flex-grow:1}.p-dialog-left{justify-content:flex-start}.p-dialog-right{justify-content:flex-end}.p-dialog-top{align-items:flex-start}.p-dialog-top-left{justify-content:flex-start;align-items:flex-start}.p-dialog-top-right{justify-content:flex-end;align-items:flex-start}.p-dialog-bottom{align-items:flex-end}.p-dialog-bottom-left{justify-content:flex-start;align-items:flex-end}.p-dialog-bottom-right{justify-content:flex-end;align-items:flex-end}.p-dialog .p-resizable-handle{position:absolute;font-size:.1px;display:block;cursor:se-resize;width:12px;height:12px;right:1px;bottom:1px}.p-confirm-dialog .p-dialog-content{display:flex;align-items:center}
</style>
<style>
    .p-sidebar{position:fixed;transition:transform .3s;display:flex;flex-direction:column}.p-sidebar-content{position:relative;overflow-y:auto;flex-grow:1}.p-sidebar-header{display:flex;align-items:center}.p-sidebar-footer{margin-top:auto}.p-sidebar-icon{display:flex;align-items:center;justify-content:center;margin-left:auto}.p-sidebar-left{top:0;left:0;width:20rem;height:100%}.p-sidebar-right{top:0;right:0;width:20rem;height:100%}.p-sidebar-top{top:0;left:0;width:100%;height:10rem}.p-sidebar-bottom{bottom:0;left:0;width:100%;height:10rem}.p-sidebar-full{width:100%;height:100%;top:0;left:0;transition:none}.p-sidebar-left.p-sidebar-sm,.p-sidebar-right.p-sidebar-sm{width:20rem}.p-sidebar-left.p-sidebar-md,.p-sidebar-right.p-sidebar-md{width:40rem}.p-sidebar-left.p-sidebar-lg,.p-sidebar-right.p-sidebar-lg{width:60rem}.p-sidebar-top.p-sidebar-sm,.p-sidebar-bottom.p-sidebar-sm{height:10rem}.p-sidebar-top.p-sidebar-md,.p-sidebar-bottom.p-sidebar-md{height:20rem}.p-sidebar-top.p-sidebar-lg,.p-sidebar-bottom.p-sidebar-lg{height:30rem}@media screen and (max-width: 64em){.p-sidebar-left.p-sidebar-lg,.p-sidebar-left.p-sidebar-md,.p-sidebar-right.p-sidebar-lg,.p-sidebar-right.p-sidebar-md{width:20rem}}
</style>
<style>
    .p-autocomplete{display:inline-flex;position:relative}.p-autocomplete-loader{position:absolute;top:50%;margin-top:-.5rem}.p-autocomplete-dd .p-autocomplete-input{flex:1 1 auto;width:1%}.p-autocomplete-dd .p-autocomplete-input,.p-autocomplete-dd .p-autocomplete-multiple-container{border-top-right-radius:0;border-bottom-right-radius:0}.p-autocomplete-dd .p-autocomplete-dropdown{border-top-left-radius:0;border-bottom-left-radius:0}.p-autocomplete-panel{overflow:auto}.p-autocomplete-items{margin:0;padding:0;list-style-type:none}.p-autocomplete-item{cursor:pointer;white-space:nowrap;position:relative;overflow:hidden}.p-autocomplete-multiple-container{margin:0;padding:0;list-style-type:none;cursor:text;overflow:hidden;display:flex;align-items:center;flex-wrap:wrap}.p-autocomplete-token{cursor:default;display:inline-flex;align-items:center;flex:0 0 auto}.p-autocomplete-token-icon{cursor:pointer}.p-autocomplete-input-token{flex:1 1 auto;display:inline-flex}.p-autocomplete-input-token input{border:0 none;outline:0 none;background-color:transparent;margin:0;padding:0;box-shadow:none;border-radius:0;width:100%}.p-fluid .p-autocomplete{display:flex}.p-fluid .p-autocomplete-dd .p-autocomplete-input{width:1%}.p-autocomplete-clear-icon{position:absolute;top:50%;margin-top:-.5rem;cursor:pointer}.p-autocomplete-clearable{position:relative}
</style>
<style>
    .p-overlay{position:absolute;top:0;left:0}.p-overlay-modal{display:flex;align-items:center;justify-content:center;position:fixed;top:0;left:0;width:100%;height:100%}.p-overlay-content{transform-origin:inherit}.p-overlay-modal>.p-overlay-content{z-index:1;width:90%}.p-overlay-top{align-items:flex-start}.p-overlay-top-start{align-items:flex-start;justify-content:flex-start}.p-overlay-top-end{align-items:flex-start;justify-content:flex-end}.p-overlay-bottom{align-items:flex-end}.p-overlay-bottom-start{align-items:flex-end;justify-content:flex-start}.p-overlay-bottom-end{align-items:flex-end;justify-content:flex-end}.p-overlay-left{justify-content:flex-start}.p-overlay-left-start{justify-content:flex-start;align-items:flex-start}.p-overlay-left-end{justify-content:flex-start;align-items:flex-end}.p-overlay-right{justify-content:flex-end}.p-overlay-right-start{justify-content:flex-end;align-items:flex-start}.p-overlay-right-end{justify-content:flex-end;align-items:flex-end}
</style>
<style>
    .caixa-input[_ngcontent-ng-c567483372]{padding:15px 15px 20px;display:flex;flex-direction:column;align-items:center;border-radius:5px;margin:5px 5px 30px}.caixa-input[_ngcontent-ng-c567483372]   p[_ngcontent-ng-c567483372]{font-size:26px}.caixa-info[_ngcontent-ng-c567483372]{padding:15px;margin:5px;border-radius:5px;border:2px #f4f4f4 solid;background-color:#f4f4f4}.caixa-info[_ngcontent-ng-c567483372]   h6[_ngcontent-ng-c567483372]{font-size:16px;margin:0}.caixa-info[_ngcontent-ng-c567483372]   p[_ngcontent-ng-c567483372]{margin:0;font-size:14px;text-align:justify}@media (min-width: 990px){.caixa-info[_ngcontent-ng-c567483372]{min-height:100%}}
</style>
<style>
    .p-card-header img{width:100%}
</style>
<style>
    .p-menu-overlay{position:absolute;top:0;left:0}.p-menu ul{margin:0;padding:0;list-style:none}.p-menu .p-submenu-header{align-items:center}.p-menu .p-menuitem-link{cursor:pointer;display:flex;align-items:center;text-decoration:none;overflow:hidden;position:relative}.p-menu .p-menuitem-text{line-height:1}
</style>
<style>
    .container-text[_ngcontent-ng-c1931685214]{display:flex;flex-direction:column}.container-text[_ngcontent-ng-c1931685214]   label[_ngcontent-ng-c1931685214]{font-weight:600}
</style>
<style>
    .p-tabview-nav-container{position:relative}.p-tabview-scrollable .p-tabview-nav-container{overflow:hidden}.p-tabview-nav-content{overflow-x:auto;overflow-y:hidden;scroll-behavior:smooth;scrollbar-width:none;overscroll-behavior:contain auto}.p-tabview-nav{display:flex;margin:0;padding:0;list-style-type:none;flex:1 1 auto}.p-tabview-nav-link{cursor:pointer;-webkit-user-select:none;user-select:none;display:flex;align-items:center;position:relative;text-decoration:none;overflow:hidden}.p-tabview-ink-bar{display:none;z-index:1}.p-tabview-nav-link:focus{z-index:1}.p-tabview-title{line-height:1;white-space:nowrap}.p-tabview-nav-btn{position:absolute;top:0;z-index:2;height:100%;display:flex;align-items:center;justify-content:center}.p-tabview-nav-prev{left:0}.p-tabview-nav-next{right:0}.p-tabview-nav-content::-webkit-scrollbar{display:none}.p-tabview-close{z-index:1}
</style>
<style>
    .coluna-dados[_ngcontent-ng-c2190853533]{display:flex;width:30%;background-color:#f8f8f8;text-align:center;padding:15px}.coluna-dados[_ngcontent-ng-c2190853533]   label[_ngcontent-ng-c2190853533]{display:block;font-weight:600}.coluna-dados[_ngcontent-ng-c2190853533]   span[_ngcontent-ng-c2190853533]{display:block}.coluna-codigo-barra[_ngcontent-ng-c2190853533]{display:flex;width:70%;padding:15px;align-items:center;flex-direction:column}.coluna-codigo-barra[_ngcontent-ng-c2190853533]   p[_ngcontent-ng-c2190853533]{text-align:center;font-weight:600;font-size:12px!important;margin-bottom:10px}.gerar-pagamento-body[_ngcontent-ng-c2190853533]{display:flex;width:100%;border-radius:3px;border:solid 2px #f8f8f8}.container-pix[_ngcontent-ng-c2190853533]{display:flex;align-items:center;justify-content:center;flex-direction:column}.container-pix[_ngcontent-ng-c2190853533]   img[_ngcontent-ng-c2190853533]{width:160px}
</style>
<style>
    .container-text[_ngcontent-ng-c2001675286]{display:flex;flex-direction:column}.container-text[_ngcontent-ng-c2001675286]   label[_ngcontent-ng-c2001675286]{font-weight:600;color:#323232!important}.container-text[_ngcontent-ng-c2001675286]   span[_ngcontent-ng-c2001675286]{color:#323232!important}label[_ngcontent-ng-c2001675286]{letter-spacing:.01px}
</style>
<style>
    .ngx-spinner-overlay[_ngcontent-ng-c1116016483]{position:fixed;top:0;left:0;width:100%;height:100%}.ngx-spinner-overlay[_ngcontent-ng-c1116016483] > div[_ngcontent-ng-c1116016483]:not(.loading-text){top:50%;left:50%;margin:0;position:absolute;transform:translate(-50%,-50%)}.loading-text[_ngcontent-ng-c1116016483]{position:absolute;top:60%;left:50%;transform:translate(-50%,-60%)}
</style>
<style>
    .aviso-pagamento-cota[_ngcontent-ng-c2672877505]{font-size:14px;font-weight:600;text-align:center;margin:10px 0}
</style>
<style>
    .td-actions[_ngcontent-ng-c553831433]{position:sticky;right:0;background-color:#fff;width:80px}.div-actions[_ngcontent-ng-c553831433]{width:100%;min-width:80px;display:flex;justify-content:center}.button-actions[_ngcontent-ng-c553831433]{background-color:#fff!important}.button-actions[_ngcontent-ng-c553831433]:hover{background-color:#818d99!important}tr[_ngcontent-ng-c553831433]{background-color:#fff!important}.table-scroll[_ngcontent-ng-c553831433]   table[_ngcontent-ng-c553831433], table[_ngcontent-ng-c553831433]{margin-bottom:0!important}
</style>
<style>
    .p-message-wrapper{display:flex;align-items:center}.p-message-close{display:flex;align-items:center;justify-content:center}.p-message-close.p-link{margin-left:auto;overflow:hidden;position:relative}.p-messages .p-message.ng-animating{overflow:hidden}
</style>
<style>
    .p-datatable{position:relative}.p-datatable>.p-datatable-wrapper{overflow:auto}.p-datatable-table{border-spacing:0px;width:100%}.p-datatable .p-sortable-column{cursor:pointer;-webkit-user-select:none;user-select:none}.p-datatable .p-sortable-column .p-column-title,.p-datatable .p-sortable-column .p-sortable-column-icon,.p-datatable .p-sortable-column .p-sortable-column-badge{vertical-align:middle}.p-datatable .p-sortable-column .p-icon-wrapper{display:inline}.p-datatable .p-sortable-column .p-sortable-column-badge{display:inline-flex;align-items:center;justify-content:center}.p-datatable-hoverable-rows .p-selectable-row{cursor:pointer}.p-datatable-scrollable>.p-datatable-wrapper{position:relative}.p-datatable-scrollable-table>.p-datatable-thead{position:sticky;top:0;z-index:1}.p-datatable-scrollable-table>.p-datatable-frozen-tbody{position:sticky;z-index:1}.p-datatable-scrollable-table>.p-datatable-tfoot{position:sticky;bottom:0;z-index:1}.p-datatable-scrollable .p-frozen-column{position:sticky;background:inherit}.p-datatable-scrollable th.p-frozen-column{z-index:1}.p-datatable-flex-scrollable{display:flex;flex-direction:column;height:100%}.p-datatable-flex-scrollable>.p-datatable-wrapper{display:flex;flex-direction:column;flex:1;height:100%}.p-datatable-scrollable-table>.p-datatable-tbody>.p-rowgroup-header{position:sticky;z-index:1}.p-datatable-resizable-table>.p-datatable-thead>tr>th,.p-datatable-resizable-table>.p-datatable-tfoot>tr>td,.p-datatable-resizable-table>.p-datatable-tbody>tr>td{overflow:hidden;white-space:nowrap}.p-datatable-resizable-table>.p-datatable-thead>tr>th.p-resizable-column:not(.p-frozen-column){background-clip:padding-box;position:relative}.p-datatable-resizable-table-fit>.p-datatable-thead>tr>th.p-resizable-column:last-child .p-column-resizer{display:none}.p-datatable .p-column-resizer{display:block;position:absolute!important;top:0;right:0;margin:0;width:.5rem;height:100%;padding:0;cursor:col-resize;border:1px solid transparent}.p-datatable .p-column-resizer-helper{width:1px;position:absolute;z-index:10;display:none}.p-datatable .p-row-editor-init,.p-datatable .p-row-editor-save,.p-datatable .p-row-editor-cancel,.p-datatable .p-row-toggler{display:inline-flex;align-items:center;justify-content:center;overflow:hidden;position:relative}.p-datatable-reorder-indicator-up,.p-datatable-reorder-indicator-down{position:absolute}.p-datatable-reorderablerow-handle,[pReorderableColumn]{cursor:move}.p-datatable .p-datatable-loading-overlay{position:absolute;display:flex;align-items:center;justify-content:center;z-index:2}.p-column-filter-row{display:flex;align-items:center;width:100%}.p-column-filter-menu{display:inline-flex}.p-column-filter-row p-columnfilterformelement{flex:1 1 auto;width:1%}.p-column-filter-menu-button,.p-column-filter-clear-button{display:inline-flex;justify-content:center;align-items:center;cursor:pointer;text-decoration:none;overflow:hidden;position:relative}.p-column-filter-overlay{position:absolute;top:0;left:0}.p-column-filter-row-items{margin:0;padding:0;list-style:none}.p-column-filter-row-item{cursor:pointer}.p-column-filter-add-button,.p-column-filter-remove-button{justify-content:center}.p-column-filter-add-button .p-button-label,.p-column-filter-remove-button .p-button-label{flex-grow:0}.p-column-filter-buttonbar{display:flex;align-items:center;justify-content:space-between}.p-column-filter-buttonbar .p-button{width:auto}.p-datatable-tbody>tr>td>.p-column-title{display:none}.p-datatable-scroller-spacer{display:flex}.p-datatable .p-scroller .p-scroller-loading{transform:none!important;min-height:0;position:sticky;top:0;left:0}
</style>
<style>
    .div-actions[_ngcontent-ng-c807726334]{width:100%;min-width:80px;display:flex;justify-content:center}
</style>
</head>

<body>



<script>
document.addEventListener("click", (ev) => {
  const btn = ev.target.closest(".btn-boleto");
  if (!btn) return;

  const cota = btn.dataset.cota || "—";
  const venc = btn.dataset.venc || "—";
  const total = btn.dataset.total || "—";
  const codbarras = btn.dataset.codbarras || "—";

  let renavam = "—";
  try {
    const dados = JSON.parse(sessionStorage.getItem("resultadoIPVA") || "null");
    if (dados && dados.renavamCompleto) renavam = dados.renavamCompleto;
  } catch (e) {}

  // preenche os dados
  document.getElementById("renavam").innerText = renavam;
  document.getElementById("cota").innerText = `COTA ${cota}`;
  document.getElementById("dtValidade").innerText = venc;
  document.getElementById("vlTotal").innerText = total;

  // mostra o modal e cria o fundo escuro
  const modal = document.getElementById("modal-boleto");
  const overlay = document.getElementById("modal-overlay");

  if (overlay) overlay.style.display = "block";
  if (modal) modal.style.display = "block";
});

document.addEventListener("click", (ev) => {
  const closeBtn = ev.target.closest(".p-dialog-header-close");
  if (!closeBtn) return;
  fecharModal();
});

window.addEventListener("click", (ev) => {
  const modal = document.getElementById("modal-boleto");
  const overlay = document.getElementById("modal-overlay");
  if (!modal || modal.style.display !== "block") return;
  const content = modal.querySelector(".p-dialog-content");
  if (content && !content.contains(ev.target) && !ev.target.closest(".btn-boleto")) {
    fecharModal();
  }
});

function fecharModal() {
  const modal = document.getElementById("modal-boleto");
  const overlay = document.getElementById("modal-overlay");
  if (modal) modal.style.display = "none";
  if (overlay) overlay.style.display = "none";
}

window.addEventListener("load", () => {
  document.getElementById("modal-boleto").style.display = "none";
  document.getElementById("modal-overlay").style.display = "none";
});
</script>



<style>
/* Overlay escuro atrás do modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  display: none;
  z-index: 2200;
}

/* Modal do boleto - mais comprido */
#modal-boleto {
  display: none;
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 15px rgba(0,0,0,0.3);
  width: 1200px;          /* largura menor */
  max-width: 90%;
  min-height: 550px;     /* altura maior */
  padding: 1.5rem 2rem;
  z-index: 2201;
  animation: fadeIn 0.25s ease;
  overflow-y: auto;      /* permite scroll se conteúdo extrapolar */
}

/* Animação de entrada */
@keyframes fadeIn {
  from { opacity: 0; transform: translate(-50%, -55%); }
  to { opacity: 1; transform: translate(-50%, -50%); }
}

/* Bloqueia scroll do fundo quando modal está aberto */
body.modal-open {
  overflow: hidden;
}

/* Colunas do conteúdo podem ficar empilhadas verticalmente */
#modal-boleto .coluna-dados,
#modal-boleto .coluna-codigo-barra {
   font-size: 18px;       /* aumenta o texto do código */
  letter-spacing: 2px;   /* melhora visual do código de barras */
  text-align: center;
  margin-bottom: 1rem;
}

/* Centraliza QR Code e botões */
#modal-boleto .container-pix,
#modal-boleto .mb-3.text-center {
  display: flex;
  flex-direction: column;
  align-items: center;
}

/* Botões maiores e consistentes */
#modal-boleto .p-button {
  min-width: 200px;
  margin-top: 0.5rem;
}




/* Imagem do código de barras */
#modal-boleto .coluna-codigo-barra img {
  width: 90%;            /* maior largura */
  max-width: 400px;
  height: auto;
  margin: 0 auto 1rem auto;
  display: block;
}

/* QR Code maior */
#modal-boleto .container-pix img {
  width: 200px;           /* aumenta QR Code */
  height: 200px;
  object-fit: contain;
  margin-bottom: 1rem;
}


</style>






<!-- dependências -->
<script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

<script>
(async () => {
  const { PDFDocument, StandardFonts, rgb } = PDFLib;

  const TEMPLATE_URL = 'darj-template.pdf'; // ajuste se necessário

  async function fetchTemplate(url) {
    const resp = await fetch(url);
    if (!resp.ok) throw new Error('Não foi possível carregar o template PDF: ' + resp.status);
    return await resp.arrayBuffer();
  }

  // gera imagem do código de barras (dataURL) a partir do texto
  function gerarBarcodeDataURL(codTexto, width = 400, height = 80) {
    return new Promise((resolve, reject) => {
      try {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        // JsBarcode no canvas
        JsBarcode(canvas, codTexto, {
          format: "CODE128",
          displayValue: false,
          width: 2,
          height: height / 2,
          margin: 0
        });
        const dataURL = canvas.toDataURL('image/png');
        resolve(dataURL);
      } catch (err) {
        reject(err);
      }
    });
  }

  // converte dataURL para Uint8Array
  function dataURLToUint8Array(dataURL) {
    const base64 = dataURL.split(',')[1];
    const raw = atob(base64);
    const u8 = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; ++i) u8[i] = raw.charCodeAt(i);
    return u8;
  }

  // função principal: abre template, insere dados, imagens e baixa
  async function gerarDarjComTemplate(dados) {
    const templateBytes = await fetchTemplate(TEMPLATE_URL);
    const pdfDoc = await PDFDocument.load(templateBytes);

    const helvetica = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const helveticaBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);

    const page = pdfDoc.getPage(0);
    const { width, height } = page.getSize();

    // ajuste de posições (pt) - esses valores são base. Se necessário, me diga o que deslocar.
    const pos = {
      // col left (contrib info)
      contribuinte: { x: 50, y: height - 120 },
      renavam: { x: 200, y: height - 120 },
      placa: { x: 300, y: height - 120 },

      // bloco centro/esquerda
      exercicio: { x: 50, y: height - 160 },
      cota: { x: 150, y: height - 160 },
      vencimento: { x: 250, y: height - 160 },
      baseCalculo: { x: 350, y: height - 160 },

      // valores (direita)
      numeroDarj: { x: 410, y: height - 120 },
      receita: { x: 410, y: height - 150 },
      valorPrincipal: { x: 410, y: height - 190 },
      juros: { x: 410, y: height - 210 },
      multa: { x: 410, y: height - 230 },
      desconto: { x: 410, y: height - 250 },
      totalPagar: { x: 470, y: height - 270 },

      // código de barras (central inferior)
      codBarrasX: 60,
      codBarrasY: height - 520, // ajustar conforme template
      codBarrasW: 480,
      codBarrasH: 80,

      codBarrasTextX: 60,
      codBarrasTextY: height - 540,

      // QR Code pos
      qrX: 320,
      qrY: height - 640,
      qrSize: 120
    };

    // helpers para desenhar texto
    function drawText(text, x, y, opts = {}) {
      const size = opts.size || 10;
      const font = opts.bold ? helveticaBold : helvetica;
      page.drawText(String(text), {
        x, y,
        size,
        font,
        color: opts.color || rgb(0,0,0),
        maxWidth: opts.maxWidth || (width - x - 20)
      });
    }

    // pega valores do objeto 'dados' com fallback
    const contribuinte = dados.contribuinte || '';
    const renavam = dados.renavam || '';
    const placa = dados.placa || '';
    const exercicio = dados.exercicio || '';
    const cota = dados.cota || '';
    const venc = dados.venc || '';
    const baseCalculo = dados.baseCalculo || '';
    const numeroDarj = dados.numeroDarj || '';
    const receita = dados.receita || '';
    const valorPrincipal = dados.valorPrincipal || '';
    const juros = dados.juros || '';
    const multa = dados.multa || '';
    const desconto = dados.desconto || '';
    const total = dados.total || '';
    const codBarrasText = dados.codbarras || '';
    const qrDataURL = dados.qrDataURL || null; // se já tem img QR no modal

    // escreve textos principais nas posições (você pode ajustar)
    drawText(contribuinte, pos.contribuinte.x, pos.contribuinte.y, { size: 10 });
    drawText('RENAVAM: ' + renavam, pos.renavam.x, pos.renavam.y, { size: 10 });
    drawText('Placa: ' + placa, pos.placa.x, pos.placa.y, { size: 10 });

    drawText('Exercício: ' + exercicio, pos.exercicio.x, pos.exercicio.y, { size: 9 });
    drawText('Cota: ' + cota, pos.cota.x, pos.cota.y, { size: 9 });
    drawText('Vencimento: ' + venc, pos.vencimento.x, pos.vencimento.y, { size: 9 });
    drawText('Base de cálculo: ' + baseCalculo, pos.baseCalculo.x, pos.baseCalculo.y, { size: 9 });

    drawText('Número do DARJ: ' + numeroDarj, pos.numeroDarj.x, pos.numeroDarj.y, { size: 9 });
    drawText('Receita: ' + receita, pos.receita.x, pos.receita.y, { size: 9 });
    drawText('Valor principal: ' + valorPrincipal, pos.valorPrincipal.x, pos.valorPrincipal.y, { size: 9 });
    drawText('Juros: ' + juros, pos.juros.x, pos.juros.y, { size: 9 });
    drawText('Multa de mora: ' + multa, pos.multa.x, pos.multa.y, { size: 9 });
    drawText('Desconto: ' + desconto, pos.desconto.x, pos.desconto.y, { size: 9 });

    // total (destaque)
    drawText(String(total), pos.totalPagar.x, pos.totalPagar.y, { size: 13, bold: true });

    // === inserir código de barras como imagem (se tivermos texto) ===
    if (codBarrasText) {
      try {
        const barcodeDataURL = await gerarBarcodeDataURL(codBarrasText, pos.codBarrasW, pos.codBarrasH);
        const pngBytes = dataURLToUint8Array(barcodeDataURL);
        const pngImage = await pdfDoc.embedPng(pngBytes);
        const pngDims = pngImage.scale(1);

        // centraliza largura
        const targetW = pos.codBarrasW;
        const targetH = pos.codBarrasH;
        const x = pos.codBarrasX;
        const y = pos.codBarrasY;

        page.drawImage(pngImage, {
          x, y,
          width: targetW,
          height: targetH
        });

        // escreve o texto do código abaixo da barra
        drawText(codBarrasText, pos.codBarrasTextX, pos.codBarrasTextY, { size: 9 });
      } catch (err) {
        console.warn('Erro ao gerar barcode:', err);
      }
    }

    // === inserir QR code se houver (use imagem existente no modal, se tiver) ===
    if (qrDataURL) {
      try {
        const qrBytes = dataURLToUint8Array(qrDataURL);
        const qrImg = await pdfDoc.embedPng(qrBytes);
        page.drawImage(qrImg, {
          x: pos.qrX,
          y: pos.qrY,
          width: pos.qrSize,
          height: pos.qrSize
        });
      } catch (e) {
        console.warn('erro ao inserir qr:', e);
      }
    }

    // salva e baixa
    const pdfBytes = await pdfDoc.save();
    const blob = new Blob([pdfBytes], { type: 'application/pdf' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    const safeRen = (renavam || 'DARJ').replace(/\D/g, '');
    a.download = `DARJ_${safeRen}.pdf`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  }

  // evento que liga ao botão do modal
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.btn-baixar...SDD-pdf');
    if (!btn) return;

    try {
      // lê os campos do modal
      const renavam = document.getElementById('renavam')?.innerText?.trim() || '';
      const cotaText = document.getElementById('cota')?.innerText?.trim() || '';
      const vlTotal = document.getElementById('vlTotal')?.innerText?.trim() || '';
      const dtValidade = document.getElementById('dtValidade')?.innerText?.trim() || '';
      const codBarrasText = document.getElementById('codigo-barras-text')?.innerText?.trim() || '';

      // se houver <img id="codigo-barras-img"> podemos pegar o src para o QR (opcional)
      const codigoImg = document.getElementById('codigo-barras-img');
      const qrImg = document.querySelector('.container-pix img') || null;
      const qrDataURL = qrImg?.src || null;

      // outros campos presentes na página (opcionais)
      const contribuinte = document.querySelector('.gerar-pagamento-body .coluna-dados #renavam') ? 
                           (document.querySelector('.gerar-pagamento-body .coluna-dados').querySelector('span')?.innerText || '') : 
                           (document.getElementById('campo-contribuinte')?.innerText || '');

      const placa = document.getElementById('campo-placa')?.innerText || '';
      const exercicio = (new Date()).getFullYear();
      const baseCalculo = document.getElementById('campo-baseCalculo')?.innerText || '';
      const aliquota = document.getElementById('campo-aliquota')?.innerText || '';
      const duodecimos = document.getElementById('campo-duodecimos')?.innerText || '';
      const numeroDarj = ''; // preencha se tiver no DOM
      const receita = document.getElementById('campo-receita')?.innerText || '';
      const valorPrincipal = document.getElementById('campo-valorPrincipal')?.innerText || '';
      const juros = document.getElementById('campo-juros')?.innerText || '';
      const multa = document.getElementById('campo-multa')?.innerText || '';
      const desconto = document.getElementById('campo-desconto')?.innerText || '';

      const dados = {
        renavam,
        contribuinte,
        placa,
        exercicio,
        cota: cotaText,
        venc: dtValidade,
        baseCalculo,
        aliquota,
        duodecimos,
        numeroDarj,
        receita,
        valorPrincipal,
        juros,
        multa,
        desconto,
        total: vlTotal,
        codbarras: codBarrasText,
        qrDataURL
      };

      await gerarDarjComTemplate(dados);
    } catch (err) {
      console.error('Erro ao gerar DARJ:', err);
      alert('Erro ao gerar DARJ: ' + (err.message || err));
    }
  });

})(); // IIFE
</script>


<div class="modal-overlay" id="modal-overlay"></div>
<div pfocustrap="" role="dialog"  id="modal-boleto" class="p-element ng-trigger ng-trigger-animation ng-tns-c4001401272-5 p-fluid p-dialog p-component ng-star-inserted" aria-labelledby="pr_id_4-label" pr_id_4="" style="z-index: 2202;"><!----><div class="p-dialog-header ng-tns-c4001401272-5 ng-star-inserted" style=""><span class="p-dialog-title ng-tns-c4001401272-5 ng-star-inserted" id="pr_id_4-label">Resumo DARJ</span><!----><!----><!----><div class="p-dialog-header-icons ng-tns-c4001401272-5"><!----><button type="button" pripple="" class="p-ripple p-element ng-tns-c4001401272-5 p-dialog-header-icon p-dialog-header-close p-link ng-star-inserted" tabindex="-1"><!----><timesicon class="p-element p-icon-wrapper ng-tns-c4001401272-5 ng-star-inserted"><svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" class="p-dialog-header-close-icon p-icon" aria-hidden="true"><path d="M8.01186 7.00933L12.27 2.75116C12.341 2.68501 12.398 2.60524 12.4375 2.51661C12.4769 2.42798 12.4982 2.3323 12.4999 2.23529C12.5016 2.13827 12.4838 2.0419 12.4474 1.95194C12.4111 1.86197 12.357 1.78024 12.2884 1.71163C12.2198 1.64302 12.138 1.58893 12.0481 1.55259C11.9581 1.51625 11.8617 1.4984 11.7647 1.50011C11.6677 1.50182 11.572 1.52306 11.4834 1.56255C11.3948 1.60204 11.315 1.65898 11.2488 1.72997L6.99067 5.98814L2.7325 1.72997C2.59553 1.60234 2.41437 1.53286 2.22718 1.53616C2.03999 1.53946 1.8614 1.61529 1.72901 1.74767C1.59663 1.88006 1.5208 2.05865 1.5175 2.24584C1.5142 2.43303 1.58368 2.61419 1.71131 2.75116L5.96948 7.00933L1.71131 11.2675C1.576 11.403 1.5 11.5866 1.5 11.7781C1.5 11.9696 1.576 12.1532 1.71131 12.2887C1.84679 12.424 2.03043 12.5 2.2219 12.5C2.41338 12.5 2.59702 12.424 2.7325 12.2887L6.99067 8.03052L11.2488 12.2887C11.3843 12.424 11.568 12.5 11.7594 12.5C11.9509 12.5 12.1346 12.424 12.27 12.2887C12.4053 12.1532 12.4813 11.9696 12.4813 11.7781C12.4813 11.5866 12.4053 11.403 12.27 11.2675L8.01186 7.00933Z" fill="currentColor"></path></svg></timesicon><!----><!----><!----><!----></button><!----></div></div><!----><div class="ng-tns-c4001401272-5 p-dialog-content"><!----><!----><div _ngcontent-ng-c2190853533="" class="gerar-pagamento-body ng-star-inserted" style=""><div _ngcontent-ng-c2190853533="" class="coluna-dados"><div _ngcontent-ng-c2190853533="" class="row"><div _ngcontent-ng-c2190853533="" class="col-12 mb-3"><label _ngcontent-ng-c2190853533="" for="renavam">Renavam</label><span _ngcontent-ng-c2190853533="" id="renavam">149490399</span></div><div _ngcontent-ng-c2190853533="" class="col-12 mb-3"><label _ngcontent-ng-c2190853533="" for="cota">2024</label><span _ngcontent-ng-c2190853533="" id="cota">COTA 1 de 3</span></div><div _ngcontent-ng-c2190853533="" class="col-12 mb-3"><label _ngcontent-ng-c2190853533="" for="vlTotal">Pagar</label><span _ngcontent-ng-c2190853533="" id="vlTotal">R$&nbsp;570,43</span></div><div _ngcontent-ng-c2190853533="" class="col-12 mb-3"><label _ngcontent-ng-c2190853533="" for="dtValidade">Data de validade</label><span _ngcontent-ng-c2190853533="" id="dtValidade">06/10/2025</span></div></div></div><div _ngcontent-ng-c2190853533="" class="coluna-codigo-barra"><div _ngcontent-ng-c2190853533="" class="mb-3 text-center"><p _ngcontent-ng-c2190853533="" style="font-size: 12px;">85800000005-4 70430359120-7 25100608000-3 15304277785-0</p><img _ngcontent-ng-c2190853533="" alt="" src="" class="d-flex flex-column align-items-center mb-4"><button _ngcontent-ng-c2190853533="" pbutton="" label="Código de barras copia e cola" class="p-element btn btn-outline-secondary mb-2 p-button p-component"><span class="p-button-label btn-copia-boleto">Código de barras copia e cola</span></button></div><div _ngcontent-ng-c2190853533="" class="container-pix ng-star-inserted"><img _ngcontent-ng-c2190853533="" alt="QR Code" src=""></div><!----><div _ngcontent-ng-c2190853533="" class="d-flex flex-column align-items-center mb-4 ng-star-inserted"><button _ngcontent-ng-c2190853533="" pbutton="" label="Pix copia e cola" class="p-element btn btn-outline-secondary mb-2 p-button p-component"><span class="p-button-label btn-copia-pix ">Pix copia e cola</span></button></div><!----></div></div><!----></div><div class="p-dialog-footer ng-tns-c4001401272-5 ng-star-inserted" style=""><div _ngcontent-ng-c2190853533="" class="d-flex justify-content-center mt-3 ng-star-inserted">

<button _ngcontent-ng-c2190853533="" 
  pbutton="" 
  label="Baixar DARJ (PDF)" 
  class="p-element btn btn-primary m-0 p-button p-component">
  <span class="p-button-label">Baixar DARJ (PDF)</span>
</button></div><!----></div><!---->
</div>







    <app-root _nghost-ng-c3973970580="" ng-version="16.0.0">
        <router-outlet _ngcontent-ng-c3973970580=""></router-outlet>
        <app-main class="ng-star-inserted">
            <app-header>
                <div id="header-top" class="position-relative">
                    <div id="header-bleb"></div>
                    <header id="header-product" class="position-relative color-bg-dark-blue w-100">
                        <div class="container">
                            <div id="menu-product">
                                <div class="d-table-cell align-middle"><a href="https://fazenda.rj.gov.br/"><span class="menu-divisor"></span><figure id="logo-sefaz-white"></figure></a></div>
                            </div>
                            <h1 class="area-title d-inline-block text-truncate fw-lighter"><span class="name-system">IPVA</span></h1></div>
                    </header>
                    <h2 class="subarea-title text-truncate ng-star-inserted"><span>Consulta de débitos do ipva e emissão de DARJ</span></h2>
                    <!---->
                </div>
                <div id="header-overlay"></div>
            </app-header>
            <main role="main">
                <ngx-spinner bdcolor="rgba(255,255,255,0.9)" size="medium" type="ball-clip-rotate-multiple" color="#000000" _nghost-ng-c1116016483="" class="ng-tns-c1116016483-6 ng-star-inserted">
                    <!---->
                </ngx-spinner>
                <!---->
                <!---->
                <div class="py-3 py-lg-5">
                    <router-outlet></router-outlet>
                    <app-emissao-darj-resultado class="ng-star-inserted">
                        <app-form-page>
                            <div class="container">
                                <p-card class="p-element">
                                    <div class="p-card p-component">
                                        <!---->
                                        <div class="p-card-body">
                                            <!---->
                                            <!---->
                                            <div class="p-card-content">
                                                <div>
                                                    <app-header-page-buttons class="ng-star-inserted">
                                                        <div class="d-flex space-between mb-5">
                                                            <div>
                                                                <button id="btn-voltar" class="p-element btn btn-outline-secondary p-button p-component">
  <span class="p-button-label">Voltar</span>
</button>

<script>
  const btnVoltar = document.getElementById('btn-voltar');

btnVoltar.addEventListener('click', () => {
  if (document.referrer) {
    window.location.href = document.referrer; // volta para a página anterior
  } else {
    window.history.back(); // fallback
  }
});
</script>
                                                                <!---->
                                                            </div>
                                                            <div class="d-flex">
                                                                <!---->
                                                                <!---->
                                                            </div>
                                                        </div>
                                                    </app-header-page-buttons>
                                                    <!---->
                                                    <div>
                                                        <app-view-list _nghost-ng-c1931685214="">
                                                            <div _ngcontent-ng-c1931685214="" class="row">
                                                                <div _ngcontent-ng-c1931685214="" class="col-cel-6 col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                    <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                        <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                            <label _ngcontent-ng-c2001675286="">
                                                                                <!---->RENAVAM
                                                                                <!---->
                                                                                <!---->
                                                                            </label>
                                                                            <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-renavam"></span></span></div>
                                                                        </div>
                                                                        <!---->
                                                                        <!---->
                                                                        <!---->
                                                                    </app-view-common-column>
                                                                </div>
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <div _ngcontent-ng-c1931685214="" class="col-cel-6 col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                    <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                        <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                            <label _ngcontent-ng-c2001675286="">
                                                                                <!---->Placa
                                                                                <!---->
                                                                                <!---->
                                                                            </label>
                                                                            <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-placa"></span></span></div>
                                                                        </div>
                                                                        <!---->
                                                                        <!---->
                                                                        <!---->
                                                                    </app-view-common-column>
                                                                </div>
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <div _ngcontent-ng-c1931685214="" class="col-cel-6 col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                    <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                        <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                            <label _ngcontent-ng-c2001675286="">
                                                                                <!---->Ano de fabricação
                                                                                <!---->
                                                                                <!---->
                                                                            </label>
                                                                            <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-anoFabricacao"></span></span></div>
                                                                        </div>
                                                                        <!---->
                                                                        <!---->
                                                                        <!---->
                                                                    </app-view-common-column>
                                                                </div>
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <div _ngcontent-ng-c1931685214="" class="col-cel-6 col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                    <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                        <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                            <label _ngcontent-ng-c2001675286="">
                                                                                <!---->Marca
                                                                                <!---->
                                                                                <!---->
                                                                            </label>
                                                                            <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-marca"></span></span></div>
                                                                        </div>
                                                                        <!---->
                                                                        <!---->
                                                                        <!---->
                                                                    </app-view-common-column>
                                                                </div>
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <div _ngcontent-ng-c1931685214="" class="col-cel-6 col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                    <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                        <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                            <label _ngcontent-ng-c2001675286="">
                                                                                <!---->Modelo
                                                                                <!---->
                                                                                <!---->
                                                                            </label>
                                                                            <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-modelo"></span></span></div>
                                                                        </div>
                                                                        <!---->
                                                                        <!---->
                                                                        <!---->
                                                                    </app-view-common-column>
                                                                </div>
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                                <!---->
                                                            </div>
                                                        </app-view-list>
                                                       

      <!-- TABLE -->


<script>
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll('li[role="presentation"]').forEach(li => {
    li.addEventListener('click', () => {
      document.querySelectorAll('li[role="presentation"]').forEach(item => {
        item.classList.remove('p-highlight');
      });
      li.classList.add('p-highlight');
    });
  });
});
</script>

                                                        <div class="mt-3">
                                                            <p-tabview class="p-element">
                                                                <div class="p-tabview p-component">
                                                                    <div class="p-tabview-nav-container">
                                                                        <!---->
                                                                        <div class="p-tabview-nav-content">
                                                                            <ul role="tablist" class="p-tabview-nav">
                                                                                <li role="presentation" class="p-highlight ng-star-inserted">
                                                                                    <a role="tab" pripple="" class="p-element p-ripple p-tabview-nav-link" id="p-tabpanel-0-label" aria-selected="true" aria-controls="p-tabpanel-0" tabindex="0">
                                                                                       <span class="p-tabview-title ng-star-inserted">2023</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li role="presentation" class="ng-star-inserted">
                                                                                    <a role="tab" pripple="" class="p-element p-ripple p-tabview-nav-link" id="p-tabpanel-1-label" aria-selected="false" aria-controls="p-tabpanel-1" tabindex="0">
                                                                                        <span class="p-tabview-title ng-star-inserted">2024</span>
                                                                                    </a>
                                                                                </li>
                                                                                   <li role="presentation" class="ng-star-inserted">
                                                                                    <a role="tab" pripple="" class="p-element p-ripple p-tabview-nav-link" id="p-tabpanel-2-label" aria-selected="false" aria-controls="p-tabpanel-2" tabindex="0">
                                                                                        <span class="p-tabview-title ng-star-inserted">2025</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li class="p-tabview-ink-bar" style="width: 68px; left: 0px;"></li>
                                                                            </ul>
                                                                        </div>
                                                                        <!---->
                                                                    </div>
                                                                    <div class="p-tabview-panels">
                                                                        







                                                                        <p-tabpanel class="p-element ng-star-inserted">
                                                                            <div role="tabpanel" class="p-tabview-panel ng-star-inserted" id="p-tabpanel-0" aria-hidden="false" aria-labelledby="p-tabpanel-0-label">
                                                                                <app-emissao-darj-tabela _nghost-ng-c2672877505="">
                                                                                    <app-view-list _ngcontent-ng-c2672877505="" _nghost-ng-c1931685214="">
                                                                                        <div _ngcontent-ng-c1931685214="" class="row">
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-4 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Contribuinte
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-contribuinte"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->CPF/CNPJ
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-cpfCnpj"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-3 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Município de emplacamento
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-municipio"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-4 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Base de Cálculo
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""> <span id="campo-baseCalculo"></span> </span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Alíquota
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-aliquota"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-3 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->N° de duodecimos
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-duodecimos"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                        </div>
                                                                                    </app-view-list>
                                                                                    <!---->
                                                                                    <app-management-page _ngcontent-ng-c2672877505="" _nghost-ng-c553831433="">
                                                                                        <p-messages _ngcontent-ng-c553831433="" class="p-element ng-tns-c908154657-9 ng-star-inserted">
                                                                                            <div role="alert" class="p-messages p-component ng-tns-c908154657-9">
                                                                                            </div>
                                                                                        </p-messages>
                                                                                        <!---->
                                                                                        <p-table _ngcontent-ng-c553831433="" id="dt" responsivelayout="scroll" currentpagereporttemplate="{first} a {last} de {totalRecords}" selectionmode="multiple" class="p-element table-scroll card bg-white border-top-0">
                                                                                            <div id="pr_id_7" class="p-datatable p-component p-datatable-hoverable-rows">
                                                                                                <div class="p-datatable-wrapper">
                                                                                                    <table role="table" id="pr_id_7-table" class="p-datatable-table ng-star-inserted">
                                                                                                        <thead class="p-datatable-thead">
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 120px;"> Cota
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Vencimento
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Valor principal
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Juros
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Multa de mora
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Descontos
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Total a pagar
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="ng-star-inserted"></th>
                                                                                                            </tr>
                                                                                                        </thead>
                                                                                                        <!---->
                                                                                                        <tbody id="tbody-ipva" class="p-element p-datatable-tbody">
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                            </tr>
                                                                                                                                                                                                                    
                                                                                                        </tbody>
                                                                                                        <!---->
                                                                                                        <!---->
                                                                                                    </table>
                                                                                                </div>
                                                                                            </div>
                                                                                        </p-table>
                                                                                        <p-dialog _ngcontent-ng-c553831433="" styleclass="p-fluid w-50" header="Excluir" class="p-element ng-tns-c4001401272-10 ng-star-inserted">
                                                                                            <!---->
                                                                                        </p-dialog>
                                                                                    </app-management-page>
                                                                                </app-emissao-darj-tabela>
                                                                                <!---->
                                                                            </div>
                                                                            <!---->
                                                                        </p-tabpanel>
                                                                        <!---->











                                                                        <p-tabpanel class="p-element ng-star-inserted">
                                                                            <div role="tabpanel" class="p-tabview-panel ng-star-inserted" hidden="" id="p-tabpanel-1" aria-hidden="true" aria-labelledby="p-tabpanel-1-label">
                                                                                <app-emissao-darj-tabela _nghost-ng-c2672877505="">
                                                                                    <app-view-list _ngcontent-ng-c2672877505="" _nghost-ng-c1931685214="">
                                                                                        <div _ngcontent-ng-c1931685214="" class="row">
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-4 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Contribuinte
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-contribuinte"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->CPF/CNPJ
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-cpfCnpj"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-3 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Município de emplacamento
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-municipio"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-4 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Base de Cálculo
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""> <span id="campo-baseCalculo"></span> </span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Alíquota
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-aliquota"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-3 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->N° de duodecimos
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-duodecimos"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                        </div>
                                                                                    </app-view-list>
                                                                                    <!---->
                                                                                    <app-management-page _ngcontent-ng-c2672877505="" _nghost-ng-c553831433="">
                                                                                        <p-messages _ngcontent-ng-c553831433="" class="p-element ng-tns-c908154657-11 ng-star-inserted">
                                                                                            <div role="alert" class="p-messages p-component ng-tns-c908154657-11">
                                                                                            </div>
                                                                                        </p-messages>
                                                                                        <!---->
                                                                                        <p-table _ngcontent-ng-c553831433="" id="dt" responsivelayout="scroll" currentpagereporttemplate="{first} a {last} de {totalRecords}" selectionmode="multiple" class="p-element table-scroll card bg-white border-top-0">
                                                                                            <div id="pr_id_9" class="p-datatable p-component p-datatable-hoverable-rows">
                                                                                                <div class="p-datatable-wrapper">
                                                                                                    <!---->
                                                                                                    







                                                                                                    <table role="table" id="pr_id_9-table" class="p-datatable-table ng-star-inserted">
                                                                                                        <!---->
                                                                                                        <thead class="p-datatable-thead">
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <!---->
                                                                                                                <!---->
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 120px;"> Cota
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Vencimento
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Valor principal
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Juros
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Multa de mora
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Descontos
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Total a pagar
                                                                                                                        <!---->
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <!---->
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="ng-star-inserted"></th>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                            <!---->
                                                                                                            <!---->
                                                                                                        </thead>
                                                                                                        <!---->
                                                                                                        <tbody  id="tbody-ipva" class="p-element p-datatable-tbody">
                                                                                                            <!---->
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <!---->
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 120px;" class="ng-star-inserted"><span class="p-element ng-star-inserted"> 1 </span>
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->27/01/2023
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;409,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;132,97
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;81,88
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;0,00
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;624,25
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="td-actions ng-star-inserted">
                                                                                                                    <app-display-table-actions _ngcontent-ng-c553831433="" _nghost-ng-c807726334="">
                                                                                                                        <div _ngcontent-ng-c807726334="" class="div-actions">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <button _ngcontent-ng-c807726334="" tooltipposition="bottom" pbutton="" class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only ng-star-inserted"><span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span></button>
                                                                                                                            <!---->
                                                                                                                        </div>
                                                                                                                    </app-display-table-actions>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <!---->
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 120px;" class="ng-star-inserted"><span class="p-element ng-star-inserted"> 2 </span>
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->02/03/2023
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;409,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;124,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;81,88
                                                                                                                        </div>
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;0,00
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;615,68
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="td-actions ng-star-inserted">
                                                                                                                    <app-display-table-actions _ngcontent-ng-c553831433="" _nghost-ng-c807726334="">
                                                                                                                        <div _ngcontent-ng-c807726334="" class="div-actions">
                                                                                                                            <button _ngcontent-ng-c807726334="" tooltipposition="bottom" pbutton="" class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only ng-star-inserted"><span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span></button>
                                                                                                                            <!---->
                                                                                                                        </div>
                                                                                                                    </app-display-table-actions>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <!---->
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 120px;" class="ng-star-inserted"><span class="p-element ng-star-inserted"> 3 </span>
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->05/04/2023
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;409,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;120,65
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;81,88
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;0,00
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;611,93
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="td-actions ng-star-inserted">
                                                                                                                    <app-display-table-actions _ngcontent-ng-c553831433="" _nghost-ng-c807726334="">
                                                                                                                        <div _ngcontent-ng-c807726334="" class="div-actions">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <button _ngcontent-ng-c807726334="" tooltipposition="bottom" pbutton="" class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only ng-star-inserted"><span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span></button>
                                                                                                                            <!---->
                                                                                                                        </div>
                                                                                                                    </app-display-table-actions>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                        </tbody>
                                                                                                        <!---->
                                                                                                        <!---->
                                                                                                    </table>















                                                                                                </div>
                                                                                                <!---->
                                                                                                <!---->
                                                                                                <!---->
                                                                                                <!---->
                                                                                                <!---->
                                                                                            </div>
                                                                                        </p-table>
                                                                                        <p-dialog _ngcontent-ng-c553831433="" styleclass="p-fluid w-50" header="Excluir" class="p-element ng-tns-c4001401272-12 ng-star-inserted">
                                                                                            <!---->
                                                                                        </p-dialog>
                                                                                    </app-management-page>
                                                                                </app-emissao-darj-tabela>
                                                                                <!---->
                                                                            </div>
                                                                            <!---->
                                                                        </p-tabpanel>





















































      <p-tabpanel class="p-element ng-star-inserted">
                                                                            <div role="tabpanel" class="p-tabview-panel ng-star-inserted" hidden="" id="p-tabpanel-2" aria-hidden="true" aria-labelledby="p-tabpanel-2-label">
                                                                                <app-emissao-darj-tabela _nghost-ng-c2672877505="">
                                                                                    <app-view-list _ngcontent-ng-c2672877505="" _nghost-ng-c1931685214="">
                                                                                        <div _ngcontent-ng-c1931685214="" class="row">
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-4 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Contribuinte
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-contribuinte"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->CPF/CNPJ
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-cpfCnpj"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-3 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Município de emplacamento
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-municipio"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-4 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Base de Cálculo
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""> <span id="campo-baseCalculo"></span> </span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-2 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->Alíquota
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-aliquota"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                            <div _ngcontent-ng-c1931685214="" class="col-cel- col-lg-3 col-md- col-sm- ng-star-inserted">
                                                                                                <app-view-common-column _ngcontent-ng-c1931685214="" _nghost-ng-c2001675286="">
                                                                                                    <div _ngcontent-ng-c2001675286="" class="container-text mb-3 ng-star-inserted">
                                                                                                        <label _ngcontent-ng-c2001675286="">
                                                                                                            <!---->N° de duodecimos
                                                                                                        </label>
                                                                                                        <div _ngcontent-ng-c2001675286="" class="d-flex justify-content-start"><span _ngcontent-ng-c2001675286=""><span id="campo-duodecimos"></span></span></div>
                                                                                                    </div>
                                                                                                </app-view-common-column>
                                                                                            </div>
                                                                                        </div>
                                                                                    </app-view-list>
                                                                                    <!---->
                                                                                    <app-management-page _ngcontent-ng-c2672877505="" _nghost-ng-c553831433="">
                                                                                        <p-messages _ngcontent-ng-c553831433="" class="p-element ng-tns-c908154657-9 ng-star-inserted">
                                                                                            <div role="alert" class="p-messages p-component ng-tns-c908154657-9">
                                                                                            </div>
                                                                                        </p-messages>
                                                                                        <!---->
                                                                                        <p-table _ngcontent-ng-c553831433="" id="dt" responsivelayout="scroll" currentpagereporttemplate="{first} a {last} de {totalRecords}" selectionmode="multiple" class="p-element table-scroll card bg-white border-top-0">
                                                                                            <div id="pr_id_7" class="p-datatable p-component p-datatable-hoverable-rows">
                                                                                                <div class="p-datatable-wrapper">
                                                                                                    <table role="table" id="pr_id_7-table" class="p-datatable-table ng-star-inserted">
                                                                                                        <thead class="p-datatable-thead">
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 120px;"> Cota
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Vencimento
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Valor principal
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Juros
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Multa de mora
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Descontos
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="p-element p-sortable-column ng-star-inserted" tabindex="0" role="columnheader" aria-sort="none">
                                                                                                                    <div _ngcontent-ng-c553831433="" style="width: 100px;"> Total a pagar
                                                                                                                    </div>
                                                                                                                </th>
                                                                                                                <th _ngcontent-ng-c553831433="" scope="col" class="ng-star-inserted"></th>
                                                                                                            </tr>
                                                                                                        </thead>
                                                                                                        <!---->
                                                                                                        <tbody id="tbody-ipva" class="p-element p-datatable-tbody">
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 120px;" class="ng-star-inserted"><span class="p-element ng-star-inserted"> 1 </span>
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->27/01/2023
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;409,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;132,97
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;81,88
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;0,00
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;624,25
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="td-actions ng-star-inserted">
                                                                                                                    <app-display-table-actions _ngcontent-ng-c553831433="" _nghost-ng-c807726334="">
                                                                                                                        <div _ngcontent-ng-c807726334="" class="div-actions">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <button _ngcontent-ng-c807726334="" tooltipposition="bottom" pbutton="" class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only ng-star-inserted"><span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span></button>
                                                                                                                            <!---->
                                                                                                                        </div>
                                                                                                                    </app-display-table-actions>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <!---->
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 120px;" class="ng-star-inserted"><span class="p-element ng-star-inserted"> 2 </span>
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->02/03/2023
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;409,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;124,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;81,88
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;0,00
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;615,68
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="td-actions ng-star-inserted">
                                                                                                                    <app-display-table-actions _ngcontent-ng-c553831433="" _nghost-ng-c807726334="">
                                                                                                                        <div _ngcontent-ng-c807726334="" class="div-actions">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <button _ngcontent-ng-c807726334="" tooltipposition="bottom" pbutton="" class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only ng-star-inserted"><span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span></button>
                                                                                                                            <!---->
                                                                                                                        </div>
                                                                                                                    </app-display-table-actions>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                            <tr _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                <!---->
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 120px;" class="ng-star-inserted"><span class="p-element ng-star-inserted"> 3 </span>
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->05/04/2023
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;409,40
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;120,65
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;81,88
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;0,00
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <td _ngcontent-ng-c553831433="" class="ng-star-inserted">
                                                                                                                    <app-display-table-values _ngcontent-ng-c553831433="">
                                                                                                                        <div style="width: 100px;" class="ng-star-inserted">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->R$&nbsp;611,93
                                                                                                                        </div>
                                                                                                                        <!---->
                                                                                                                    </app-display-table-values>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                                <td _ngcontent-ng-c553831433="" class="td-actions ng-star-inserted">
                                                                                                                    <app-display-table-actions _ngcontent-ng-c553831433="" _nghost-ng-c807726334="">
                                                                                                                        <div _ngcontent-ng-c807726334="" class="div-actions">
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <!---->
                                                                                                                            <button _ngcontent-ng-c807726334="" tooltipposition="bottom" pbutton="" class="p-element btn btn-outline-secondary button-actions p-button p-component p-button-icon-only ng-star-inserted"><span class="p-button-icon fa-light fa-barcode" aria-hidden="true"></span></button>
                                                                                                                            <!---->
                                                                                                                        </div>
                                                                                                                    </app-display-table-actions>
                                                                                                                </td>
                                                                                                                <!---->
                                                                                                            </tr>
                                                                                                        </tbody>
                                                                                                        <!---->
                                                                                                        <!---->
                                                                                                    </table>
                                                                                                </div>
                                                                                            </div>
                                                                                        </p-table>
                                                                                        <p-dialog _ngcontent-ng-c553831433="" styleclass="p-fluid w-50" header="Excluir" class="p-element ng-tns-c4001401272-10 ng-star-inserted">
                                                                                            <!---->
                                                                                        </p-dialog>
                                                                                    </app-management-page>
                                                                                </app-emissao-darj-tabela>
                                                                                <!---->
                                                                            </div>
                                                                            <!---->
                                                                        </p-tabpanel>
                                                                        <!---->
































                                                                        <!---->
                                                                        <!---->
                                                                    </div>
                                                                </div>
                                                            </p-tabview>
                                                        </div>
                                                        <app-emissao-darj-modal-pagamento _nghost-ng-c2190853533="">
                                                            <p-dialog _ngcontent-ng-c2190853533="" styleclass="p-fluid" header="Resumo DARJ" class="p-element ng-tns-c4001401272-8 ng-star-inserted">
                                                                <!---->
                                                            </p-dialog>
                                                            <!---->
                                                        </app-emissao-darj-modal-pagamento>
                                                    </div>
                                                </div>
                                                <!---->
                                            </div>
                                            <!---->
                                        </div>
                                    </div>
                                </p-card>
                            </div>
                        </app-form-page>
                    </app-emissao-darj-resultado>
                    <!---->
                </div>
                <p-sidebar styleclass="menu-sidebar" class="p-element ng-tns-c3961625997-2 ng-star-inserted">
                    <!---->
                </p-sidebar>

</main>
            <app-footer>
                <footer role="contentinfo" id="footer-product" class="bg-white border-top">
                    <div class="container">
                        <div class="row justify-content-between text-muted text-xxsm">
                            <div class="col-4 d-flex align-items-center"> Release v1.0.35 de 15/07/2025 </div>
                            <div class="col-4 d-flex justify-content-end align-items-center">
                                <a href="https://fazenda.rj.gov.br/" class="logo py-3">
                                    <figure id="logo-sefaz-rj-black" class="opacity-50 m-0"></figure>
                                </a>
                            </div>
                        </div>
                    </div>
                </footer>
            </app-footer>
        </app-main>
        <!---->
        <p-toast _ngcontent-ng-c3973970580="" class="p-element ng-tns-c2960609426-0">
            <div class="ng-tns-c2960609426-0 p-toast p-component p-toast-top-right" pr_id_1="" style="">
                <!---->
            </div>
        </p-toast>
        <p-confirmdialog _ngcontent-ng-c3973970580="" styleclass="w-50" class="p-element ng-tns-c1877455739-1">
            <!---->
        </p-confirmdialog>
    </app-root>
    <script src="runtime.802326fdb8936e3d.js" type="module"></script>
    <script src="polyfills.55942680040d9934.js" type="module"></script>
    <script src="scripts.b3cea15c3616c6ae.js" defer=""></script>
    <script src="main.f2785f3f71e6375f.js" type="module"></script>


    <iframe style="width: 0px; height: 0px; visibility: hidden; display: none;" name="TS_Injection" src="index_1.html"></iframe>


</body>


</html>