<section class="hero" data-hero="equipements"><div class="eyebrow">Accueil › Équipements</div><h1>Équipements agricoles</h1><p>Gérez votre parc matériel, planifiez les révisions et suivez l'historique de maintenance.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">⚙</div><div><strong>3</strong><span>Équipements</span></div></div>
  <div class="kpi"><div class="kpi-icon">✅</div><div><strong>2</strong><span>Opérationnels</span></div></div>
  <div class="kpi"><div class="kpi-icon">🛠</div><div><strong>1</strong><span>Maintenance prévue</span></div></div>
  <div class="kpi"><div class="kpi-icon">▤</div><div><strong>8</strong><span>Maintenances — démo</span></div></div>
</div>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Parc matériel</h2>
      <p class="subtitle">Inventaire des machines et équipements d'exploitation</p>
    </div>
    <button class="primary-btn" data-demo>＋ Ajouter un équipement</button>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Aperçu</th>
          <th>Équipement</th>
          <th>Type</th>
          <th>État</th>
          <th>Dernière maintenance</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $equipImgs = [
          'Tracteur agricole' => '14_tracteur_agricole.png',
          'Pompe d’irrigation' => '03_eau.png',
          'Motoculteur' => '06_tracteur.png'
        ];
        foreach($data['equipements'] as $eq):
          $eqThumb = $equipImgs[$eq['nom']] ?? '06_tracteur.png';
        ?>
        <tr>
          <td style="width:65px">
            <img src="public/img/<?=$eqThumb?>" alt="<?=e($eq['nom'])?>" style="width:48px;height:40px;object-fit:cover;border-radius:8px">
          </td>
          <td><strong><?=e($eq['nom'])?></strong></td>
          <td><span class="muted-pill"><?=e($eq['type'])?></span></td>
          <td><span class="status <?=($eq['etat']==='Opérationnel'?'':'warning')?>"><?=e($eq['etat'])?></span></td>
          <td><?=e($eq['maintenance'])?></td>
          <td>
            <div class="actions">
              <button class="outline-btn" data-demo>Modifier</button>
              <button class="ghost-btn" data-demo>Maintenance</button>
              <button class="danger-btn" data-demo>Archiver</button>
              <button class="danger-btn" data-delete="<?=e($eq['nom'])?>">Supprimer</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<div class="two-grid">
  <section class="sheet">
    <h2 class="section-title">Enregistrer une maintenance</h2>
    <p class="small text-secondary" style="margin-bottom:14px">Formulaire de suivi préventif et curatif.</p>
    <form data-demo-form>
      <div class="form-grid">
        <div class="form-control">
          <label>Équipement</label>
          <select>
            <option>Tracteur agricole</option>
            <option>Pompe d'irrigation</option>
            <option>Motoculteur</option>
          </select>
        </div>
        <div class="form-control">
          <label>Date</label>
          <input type="date" required>
        </div>
        <div class="form-control">
          <label>Coût (DT)</label>
          <input type="number" step="0.01" min="0" placeholder="ex. 120.50">
        </div>
        <div class="form-control">
          <label>Description des travaux</label>
          <input required maxlength="250" pattern=".*\S.*" placeholder="Vidange, changement filtres...">
        </div>
      </div>
      <div class="form-foot">
        <button class="primary-btn">Enregistrer l'intervention</button>
      </div>
    </form>
  </section>

  <section class="sheet">
    <h2 class="section-title">Historique des interventions</h2>
    <p class="small text-secondary" style="margin-bottom:14px">Dernières opérations consignées</p>
    <div class="stack">
      <div class="mini-item" style="display:flex;gap:12px;align-items:center">
        <img src="public/img/06_tracteur.png" alt="Tracteur" style="width:48px;height:48px;object-fit:cover;border-radius:10px">
        <div>
          <strong>Tracteur agricole : vidange et révision</strong>
          <div class="fine">02/06/2024 · Coût : 180,00 DT · <span class="status">Effectué</span></div>
        </div>
      </div>
      <div class="mini-item" style="display:flex;gap:12px;align-items:center">
        <img src="public/img/06_tracteur.png" alt="Motoculteur" style="width:48px;height:48px;object-fit:cover;border-radius:10px">
        <div>
          <strong>Motoculteur : entretien carburateur</strong>
          <div class="fine">18/05/2024 · Coût : 65,00 DT · <span class="status">Effectué</span></div>
        </div>
      </div>
    </div>
  </section>
</div>
