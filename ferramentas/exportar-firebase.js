// Exporta o conteúdo do site antigo do MEP (Firebase) para um arquivo mep-export.json.
// Como usar: abra https://mep.org.br no Chrome, aperte F12, vá na aba "Console",
// cole este código inteiro e aperte Enter. Depois envie o arquivo baixado em
// WordPress > Painel MEP > Importar do site antigo > Opção 2.
(async () => {
  const V = '12.11.0';
  const fallback = {
    apiKey: 'AIzaSyB4IbEvGk2NBXn0ZeQUV864v6dTO-JK9lw',
    authDomain: 'gen-lang-client-0334135256.firebaseapp.com',
    projectId: 'gen-lang-client-0334135256',
    appId: '1:871325035849:web:904971a93cab73042efe98',
    firestoreDatabaseId: 'ai-studio-74ddc354-42b8-4030-aa3e-6c7004ef9699',
  };

  // 1. Descobre a configuração do Firebase que o próprio site usa.
  const cfg = {};
  const sources = [...document.querySelectorAll('script[src]')].map((s) => s.src);
  for (const src of sources) {
    try {
      const js = await (await fetch(src)).text();
      for (const key of ['apiKey', 'authDomain', 'projectId', 'appId', 'firestoreDatabaseId', 'storageBucket']) {
        const m = js.match(new RegExp('["\']?' + key + '["\']?\\s*:\\s*["\']([^"\']+)["\']'));
        if (m && !cfg[key]) cfg[key] = m[1];
      }
    } catch (e) { /* ignora */ }
  }
  for (const k of Object.keys(fallback)) if (!cfg[k]) cfg[k] = fallback[k];
  console.log('Configuração do Firebase usada pelo site:', { projectId: cfg.projectId, firestoreDatabaseId: cfg.firestoreDatabaseId });

  const { initializeApp } = await import(`https://www.gstatic.com/firebasejs/${V}/firebase-app.js`);
  const { getAuth, signInWithEmailAndPassword } = await import(`https://www.gstatic.com/firebasejs/${V}/firebase-auth.js`);
  const { getFirestore, collection, getDocs } = await import(`https://www.gstatic.com/firebasejs/${V}/firebase-firestore.js`);

  const app = initializeApp(cfg, 'mep-export-' + Date.now());
  const db = cfg.firestoreDatabaseId ? getFirestore(app, cfg.firestoreDatabaseId) : getFirestore(app);

  // 2. Entra com o login de admin do painel antigo.
  const email = prompt('E-mail de admin do painel antigo:');
  const password = prompt('Senha:');
  try {
    await signInWithEmailAndPassword(getAuth(app), email, password);
  } catch (e) {
    alert('Login recusado: ' + e.code);
    return;
  }

  // 3. Lê todas as coleções.
  const plain = (v) => {
    if (v && typeof v.toDate === 'function') return v.toDate().toISOString();
    if (Array.isArray(v)) return v.map(plain);
    if (v && typeof v === 'object') { const o = {}; for (const k in v) o[k] = plain(v[k]); return o; }
    return v;
  };
  const out = {};
  const report = [];
  for (const col of ['news', 'events', 'institutions', 'articles', 'downloads', 'slides', 'featuredModules', 'users']) {
    try {
      const snap = await getDocs(collection(db, col));
      out[col] = snap.docs.map((d) => ({ id: d.id, ...plain(d.data()) }));
      report.push(`${col}: ${out[col].length}`);
    } catch (e) {
      report.push(`${col}: ERRO ${e.code || e.message}`);
    }
  }
  console.log('Resultado:\n' + report.join('\n'));

  // 4. Baixa o arquivo.
  const blob = new Blob([JSON.stringify(out, null, 2)], { type: 'application/json' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'mep-export.json';
  document.body.appendChild(a);
  a.click();
  alert('Pronto! Arquivo mep-export.json baixado.\n\n' + report.join('\n'));
})();
