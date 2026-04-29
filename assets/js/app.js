// ============================================================
// assets/js/scanner.js — Lecture code-barres via QuaggaJS
// ============================================================

const Scanner = (() => {
  let actif = false;

  function demarrer(onDetecte) {
    if (actif) return;

    Quagga.init({
      inputStream: {
        name: 'Live',
        type: 'LiveStream',
        target: document.getElementById('scanner-video'),
        constraints: { facingMode: 'environment', width: 640, height: 480 },
      },
      decoder: {
        readers: ['ean_reader', 'ean_8_reader', 'code_128_reader', 'code_39_reader'],
      },
      locate: true,
    }, (err) => {
      if (err) { console.error('Scanner init:', err); return; }
      Quagga.start();
      actif = true;
    });

    // Éviter les faux positifs : confirmer 3 lectures identiques
    const compteur = {};
    Quagga.onDetected((result) => {
      const code = result.codeResult.code;
      compteur[code] = (compteur[code] || 0) + 1;
      if (compteur[code] >= 3) {
        Object.keys(compteur).forEach(k => delete compteur[k]);
        onDetecte(code);
      }
    });
  }

  function arreter() {
    if (!actif) return;
    Quagga.stop();
    actif = false;
  }

  return { demarrer, arreter };
})();

// ============================================================
// assets/js/caisse.js — Gestion du panier côté client
// ============================================================

const Caisse = (() => {
  let panier = [];

  function ajouterParCode(codeBarre) {
    fetch('/fac/api/produit.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ code_barre: codeBarre }),
    })
    .then(r => r.json())
    .then(data => {
      if (!data.succes) { afficherAlerte(data.message, 'danger'); return; }
      ajouterAuPanier(data.produit);
    })
    .catch(() => afficherAlerte('Erreur réseau.', 'danger'));
  }

  function ajouterAuPanier(produit, quantite = 1) {
    const existant = panier.find(i => i.produit_id === produit.id);
    if (existant) {
      existant.quantite += quantite;
    } else {
      panier.push({ produit_id: produit.id, nom: produit.nom, prix_ht: produit.prix_ht, quantite });
    }
    renderPanier();
  }

  function retirerDuPanier(produitId) {
    panier = panier.filter(i => i.produit_id !== produitId);
    renderPanier();
  }

  function renderPanier() {
    const tbody  = document.getElementById('panier-tbody');
    const TVA    = 0.18;
    if (!tbody) return;

    let totalHT = 0;
    tbody.innerHTML = panier.map(item => {
      const stHT  = item.prix_ht * item.quantite;
      const stTTC = stHT * (1 + TVA);
      totalHT += stHT;
      return `<tr>
        <td>${item.nom}</td>
        <td>${item.prix_ht.toLocaleString()}</td>
        <td>
          <input type="number" min="1" value="${item.quantite}" class="form-control"
            style="width:70px" onchange="Caisse.changerQte('${item.produit_id}', this.value)">
        </td>
        <td>${stHT.toLocaleString()}</td>
        <td>${stTTC.toLocaleString()}</td>
        <td><button class="btn btn-danger btn-sm" onclick="Caisse.retirer('${item.produit_id}')">✕</button></td>
      </tr>`;
    }).join('');

    const tva = totalHT * TVA;
    document.getElementById('total-ht').textContent  = totalHT.toLocaleString();
    document.getElementById('total-tva').textContent = tva.toLocaleString();
    document.getElementById('total-ttc').textContent = (totalHT + tva).toLocaleString();
    document.getElementById('panier-data').value = JSON.stringify(panier);
  }

  function changerQte(produitId, val) {
    const item = panier.find(i => i.produit_id === produitId);
    if (item) { item.quantite = Math.max(1, parseInt(val) || 1); renderPanier(); }
  }

  function vider() { panier = []; renderPanier(); }

  function afficherAlerte(msg, type = 'danger') {
    const zone = document.getElementById('alerte-zone');
    if (!zone) return;
    zone.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
    setTimeout(() => zone.innerHTML = '', 4000);
  }

  return { ajouterParCode, ajouterAuPanier, retirer: retirerDuPanier, changerQte, vider, renderPanier };
})();
