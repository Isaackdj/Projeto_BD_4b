<?php require "conexao.php"; $equipes = buscarEquipes($pdo); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chaveamento – Copa ETEC</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{
    --grama:#0f4d2e; --grama-esc:#0a3520; --giz:#f6f7f2;
    --tinta:#16251c; --cartao:#f2c230; --suave:#bcd0b8;
  }
  *{box-sizing:border-box}
  body{margin:0; font-family:"Barlow",system-ui,sans-serif; background:var(--grama-esc); color:var(--giz); line-height:1.5}
  .wrap{max-width:1040px; margin:0 auto; padding:0 16px}
  header{padding:40px 0 8px}
  h1{font-family:"Barlow Condensed",Impact,sans-serif; font-weight:700; font-size:clamp(2.4rem,8vw,3.8rem); line-height:.95; margin:0 0 8px}
  .info{margin:0; color:var(--suave)}
  .barra{display:flex; flex-wrap:wrap; gap:10px; margin:18px 0 16px}
  .btn{
    font:inherit; font-weight:700; cursor:pointer; text-decoration:none; text-align:center;
    padding:10px 16px; border-radius:6px; border:2px solid var(--cartao);
    background:var(--cartao); color:var(--tinta);
  }
  .btn:hover{background:#e6b61f; border-color:#e6b61f}
  .btn.sec{background:transparent; color:var(--giz); border-color:rgba(246,247,242,.4)}
  .btn.sec:hover{border-color:var(--giz); background:rgba(246,247,242,.08)}
  .btn:disabled{opacity:.45; cursor:not-allowed}
  .btn:focus-visible,.time:focus-visible{outline:3px solid var(--cartao); outline-offset:2px}

  .rolagem{overflow-x:auto; background:var(--grama); border-radius:10px; padding:28px 20px 110px}
  #palco{position:relative; width:1000px; height:340px; margin:0 auto}
  #linhas{position:absolute; inset:0; pointer-events:none}
  #linhas path{fill:none; stroke:rgba(246,247,242,.45); stroke-width:2}

  .caixa{
    position:absolute; height:38px; border-radius:5px; margin:0;
    border:2px solid rgba(246,247,242,.4); background:transparent;
  }
  .time{
    width:170px; display:flex; align-items:center; gap:8px; padding:0 10px 0 0; overflow:visible;
    font:inherit; font-weight:600; text-align:left; cursor:pointer;
    background:var(--giz); color:var(--tinta); border-color:var(--giz);
    transition:transform .15s ease;
  }
  .time:hover,.time:focus-visible,.time.aberto{transform:scale(1.1); z-index:10}
  .num{
    flex:none; width:32px; height:100%; display:grid; place-items:center;
    background:var(--cartao); border-radius:3px 0 0 3px;
    font-family:"Barlow Condensed",sans-serif; font-weight:700; font-size:1.15rem;
  }
  .nome{white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
  .vaga{
    width:170px; display:flex; align-items:center; gap:8px; padding:0 10px 0 0;
    border-style:dashed; color:var(--suave); cursor:default; font-weight:500;
  }
  .vaga .num{background:rgba(246,247,242,.18); color:var(--suave)}

  .pop{
    display:none; position:absolute; top:calc(100% + 8px); left:0; z-index:20;
    width:210px; padding:10px 12px; border-radius:6px; font-weight:500; font-size:.95rem; line-height:1.35;
    background:var(--tinta); color:var(--giz); border:2px solid var(--cartao); box-shadow:0 8px 20px rgba(0,0,0,.35);
  }
  .dir .pop{left:auto; right:0}
  .pop b{display:block; font-size:1.05rem; margin-bottom:4px}
  .pop span{display:block}
  .time:hover .pop,.time:focus-visible .pop,.time.aberto .pop{display:block}

  .dica{margin:12px 0 40px; color:var(--suave); font-size:.9rem}
  @media (prefers-reduced-motion:reduce){ .time{transition:none} }
</style>
</head>
<body>

<div class="wrap">
  <header>
    <h1>Chaveamento<br>Copa ETEC</h1>
    <p class="info" id="resumo"></p>
  </header>

  <div class="barra">
    <button class="btn" id="sortear" type="button">Sortear novamente</button>
    <a class="btn sec" id="nova" href="inscricao-copa-etec.html">Inscrever outra equipe</a>
    <button class="btn sec" id="limpar" type="button">Limpar inscrições</button>
  </div>

  <div class="rolagem">
    <div id="palco">
      <svg id="linhas" width="1000" height="340" viewBox="0 0 1000 340" aria-hidden="true"></svg>
    </div>
  </div>
  <p class="dica">Passe o mouse ou toque em uma equipe para ver o capitão e a turma. No celular, arraste o chaveamento para os lados.</p>
</div>

<script>
  const VAGAS = 8;
  // Equipes vindas do MySQL (cada uma já traz a posição sorteada)
  const times = <?= json_encode($equipes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

  // Monta as 8 posições: id do time na posição sorteada, ou null (vaga aberta)
  function sorteioAtual() {
    const s = Array(VAGAS).fill(null);
    times.forEach(t => { s[t.posicao - 1] = t.id; });
    return s;
  }

  // Posições (y = centro da caixa)
  const TH = 38;
  const ys = [45, 115, 215, 285];
  const pos = {
    times: [0, 1, 2, 3].map(i => ({ x: 0, y: ys[i] })).concat([0, 1, 2, 3].map(i => ({ x: 830, y: ys[i] }))),
    venc: [{ x: 210, y: 80 }, { x: 210, y: 250 }, { x: 640, y: 80 }, { x: 640, y: 250 }],
    final: [{ x: 395, y: 165, w: 100 }, { x: 505, y: 165, w: 100 }]
  };

  const palco = document.getElementById("palco");
  const linhas = document.getElementById("linhas");

  function caixa(x, y, w, classe) {
    const el = document.createElement(classe.includes("time") ? "button" : "div");
    if (el.tagName === "BUTTON") el.type = "button";
    el.className = "caixa " + classe;
    el.style.left = x + "px";
    el.style.top = (y - TH / 2) + "px";
    if (w) el.style.width = w + "px";
    palco.appendChild(el);
    return el;
  }

  function desenharLinhas() {
    const d = [];
    // esquerda
    [[0, 1, 0], [2, 3, 1]].forEach(([a, b, w]) => {
      d.push(`M170,${ys[a]}H190M170,${ys[b]}H190M190,${ys[a]}V${ys[b]}M190,${pos.venc[w].y}H210`);
    });
    // direita
    [[0, 1, 2], [2, 3, 3]].forEach(([a, b, w]) => {
      d.push(`M830,${ys[a]}H810M830,${ys[b]}H810M810,${ys[a]}V${ys[b]}M810,${pos.venc[w].y}H790`);
    });
    // vencedores -> finalistas
    d.push("M360,80H378M360,250H378M378,80V250M378,165H395");
    d.push("M640,80H622M640,250H622M622,80V250M622,165H605");
    d.push("M495,165H505");
    linhas.innerHTML = '<path d="' + d.join("") + '"/>';
  }

  function montar() {
    palco.querySelectorAll(".caixa").forEach(e => e.remove());
    desenharLinhas();

    const sorteio = sorteioAtual();

    sorteio.forEach((id, i) => {
      const t = times.find(x => x.id === id);
      const p = pos.times[i];
      const lado = i >= 4 ? " dir" : "";

      if (!t) {
        const v = caixa(p.x, p.y, 170, "vaga");
        v.innerHTML = '<span class="num">' + (i + 1) + '</span><span class="nome">Vaga aberta</span>';
        return;
      }

      const b = caixa(p.x, p.y, 170, "time" + lado);
      b.setAttribute("aria-expanded", "false");

      const num = document.createElement("span"); num.className = "num"; num.textContent = i + 1;
      const nome = document.createElement("span"); nome.className = "nome"; nome.textContent = t.equipe;

      const pop = document.createElement("span"); pop.className = "pop";
      const tit = document.createElement("b"); tit.textContent = t.equipe;
      const cap = document.createElement("span"); cap.textContent = "Capitão: " + t.capitao;
      const tur = document.createElement("span"); tur.textContent = "Turma: " + t.turma;
      pop.append(tit, cap, tur);

      b.append(num, nome, pop);
      b.addEventListener("click", e => {
        e.stopPropagation();
        const abrir = !b.classList.contains("aberto");
        fechar();
        b.classList.toggle("aberto", abrir);
        b.setAttribute("aria-expanded", abrir);
      });
    });

    // caixas das fases seguintes (vazias, aguardando os resultados)
    pos.venc.forEach(p => caixa(p.x, p.y, 150, "prox"));
    pos.final.forEach(p => caixa(p.x, p.y, p.w, "prox"));

    const n = times.length;
    document.getElementById("resumo").textContent =
      n === 0 ? "Nenhuma equipe inscrita ainda. Faça a primeira inscrição para montar o chaveamento."
      : "Quartas de final · " + n + " de " + VAGAS + " equipes inscritas" + (n < VAGAS ? " (as vagas restantes aparecem em aberto)." : ".");
    document.getElementById("sortear").disabled = n < 2;
  }

  function fechar() {
    palco.querySelectorAll(".time.aberto").forEach(e => { e.classList.remove("aberto"); e.setAttribute("aria-expanded", "false"); });
  }
  document.addEventListener("click", fechar);

  function enviar(url) { fetch(url, { method: "POST" }).then(() => location.reload()); }
  document.getElementById("sortear").addEventListener("click", () => enviar("sortear.php"));
  document.getElementById("limpar").addEventListener("click", () => {
    if (confirm("Apagar todas as equipes inscritas e o sorteio?")) enviar("limpar.php");
  });

  montar();
</script>
</body>
</html>
