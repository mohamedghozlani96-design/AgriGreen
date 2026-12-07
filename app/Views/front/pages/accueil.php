<main class="w-full pt-20 bg-surface min-h-screen" id="accueil">
    <div class="flex flex-col w-full">
      <!-- HERO SECTION -->
      <section
        class="relative w-full overflow-hidden bg-gradient-to-b from-surface via-surface-container-lowest to-surface pt-6 pb-14 lg:pt-8 lg:pb-16 stitchhero"
        id="hero">
        <div class="max-w-7xl mx-auto px-gutter flex flex-col items-center text-center">
          <!-- Tagline Pill -->
          <div
            class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-surface-container text-secondary font-label-md text-label-md tracking-wide shadow-sm mb-5 border border-outline-variant/30">
            <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
            Plateforme tunisienne de gestion agricole durable
          </div>
          <!-- Main Headline -->
          <h1
            class="font-headline-lg text-[34px] sm:text-[44px] lg:text-[58px] lg:leading-[1.12] text-primary tracking-tight max-w-4xl mb-5 herotitle">
            L’agriculture durable, <span class="italic font-normal text-tertiary">simplement.</span>
          </h1>
          <!-- Subtitle -->
          <p
            class="font-body-lg text-[16px] sm:text-[18px] text-on-surface-variant max-w-3xl mb-8 text-balance leading-relaxed">
            Gérez vos parcelles et vos cultures, planifiez vos irrigations, valorisez vos résidus agricoles, consultez
            des conseils écologiques, suivez vos équipements et contrôlez vos dépenses. AgriGreen réunit six outils
            essentiels pour simplifier la gestion de votre exploitation agricole en Tunisie.
          </p>
          <!-- CTA Action Group -->
          <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 w-full max-w-md mb-10">
            <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg shadow-[0_8px_20px_rgba(19,51,32,0.16)] hover:bg-primary transition-all group font-semibold"
              data-path="inscription" href="<?= route('inscription') ?>">
              <span>Commencer gratuitement</span>
              <span
                class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </a>
            <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-surface-container text-primary font-label-lg text-label-lg hover:bg-surface-container-high transition-colors font-medium border border-outline-variant/30"
              href="#modules">
              <span>Découvrir la plateforme</span>
              <span class="material-symbols-outlined text-[18px]">expand_more</span>
            </a>
          </div>
          <!-- Value Badges Strip -->
          <div
            class="flex flex-wrap items-center justify-center gap-y-2.5 gap-x-6 text-on-surface-variant font-label-md text-label-md mb-12">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]"
                style="font-variation-settings: 'FILL' 1;">eco</span>
              <span>Pensé pour les exploitations agricoles tunisiennes</span>
            </div>
            <span class="hidden sm:inline text-outline-variant">•</span>
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]"
                style="font-variation-settings: 'FILL' 1;">water_drop</span>
              <span>Gestion raisonnée de l’eau</span>
            </div>
            <span class="hidden sm:inline text-outline-variant">•</span>
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]"
                style="font-variation-settings: 'FILL' 1;">recycling</span>
              <span>Économie circulaire &amp; Valorisation</span>
            </div>
          </div>
          <!-- Visual Showcase Card with Aerial Olive Terroir View (IMAGE_7) -->
          <div
            class="relative w-full rounded-2xl overflow-hidden shadow-[0_20px_45px_rgba(19,51,32,0.1)] bg-surface-container-low p-2 sm:p-3 border border-outline-variant/40">
            <div class="relative w-full h-[360px] sm:h-[440px] lg:h-[500px] rounded-xl overflow-hidden herovisual">
              <img alt="Vallée agricole et oliveraie ensoleillée en Tunisie"
                class="w-full h-full object-cover transform scale-100 hover:scale-[1.01] transition-transform duration-700 ease-out"
                data-alt="Vallée agricole et oliveraie ensoleillée en Tunisie" decoding="async" fetchpriority="high"
                id="photo" loading="eager" src="public/stitch/assets/images/Vallée agricole et oliveraie ensoleillée.png" />
              <!-- Subtle Mediterranean amber and forest gradient overlays -->
              <div class="absolute inset-0 bg-gradient-to-t from-primary/85 via-primary/25 to-transparent"></div>
              <div
                class="absolute inset-0 bg-gradient-to-r from-primary/30 via-transparent to-primary/20 pointer-events-none">
              </div>
              <!-- Floating Agroecological Demonstration Indicators (No unverified claims) -->
              <div
                class="absolute bottom-4 left-4 right-4 sm:bottom-6 sm:left-6 sm:right-6 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div
                  class="p-4 rounded-xl bg-surface/92 backdrop-blur-md shadow-md border border-white/60 flex items-center gap-3.5 text-left lift">
                  <div
                    class="w-11 h-11 rounded-lg bg-primary/10 flex items-center justify-center text-primary flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">landscape</span>
                  </div>
                  <div class="min-w-0">
                    <span class="block font-headline-sm text-[16px] text-primary leading-tight font-bold">Parcelles et
                      cultures</span>
                    <span class="block font-body-sm text-[12px] text-on-surface-variant truncate">Gestion des parcelles
                      &amp; cultures &amp; cultures</span>
                  </div>
                </div>
                <div
                  class="p-4 rounded-xl bg-surface/92 backdrop-blur-md shadow-md border border-white/60 flex items-center gap-3.5 text-left lift">
                  <div
                    class="w-11 h-11 rounded-lg bg-secondary/10 flex items-center justify-center text-secondary flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]"
                      style="font-variation-settings: 'FILL' 1;">water_drop</span>
                  </div>
                  <div class="min-w-0">
                    <span class="block font-headline-sm text-[16px] text-secondary leading-tight font-bold">Gestion de
                      l'irrigation</span>
                    <span class="block font-body-sm text-[12px] text-on-surface-variant truncate">Plans, arrosages &amp;
                      eau</span>
                  </div>
                </div>
                <div
                  class="p-4 rounded-xl bg-surface/92 backdrop-blur-md shadow-md border border-white/60 flex items-center gap-3.5 text-left lift">
                  <div
                    class="w-11 h-11 rounded-lg bg-tertiary/15 flex items-center justify-center text-tertiary flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">compost</span>
                  </div>
                  <div class="min-w-0">
                    <span class="block font-headline-sm text-[16px] text-primary leading-tight font-bold">Valorisation
                      des résidus</span>
                    <span class="block font-body-sm text-[12px] text-on-surface-variant truncate">Annonces &amp;
                      échanges directs</span>
                  </div>
                </div>
              </div>
              <div aria-label="Changer le visuel de la présentation" class="switcher">
                <button aria-label="Vallée agricole et oliveraie ensoleillée" aria-pressed="true"
                  class="slidebtn is-active" data-slide="0" title="Vallée agricole et oliveraie ensoleillée"
                  type="button"></button>
                <button aria-label="Ferme méditerranéenne irriguée sous le soleil" aria-pressed="false"
                  class="slidebtn" data-slide="1" title="Ferme méditerranéenne irriguée sous le soleil"
                  type="button"></button>
                <button aria-label="Gestion des résidus agricoles à l’oliveraie" aria-pressed="false" class="slidebtn"
                  data-slide="2" title="Gestion des résidus agricoles à l’oliveraie" type="button"></button>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 1: LES SIX MODULES AGRICOLES DE LA PLATEFORME (STRICT 6 MODULES, NO TECH/AI JARGON) -->
      <section class="w-full bg-surface-container-low py-14 lg:py-16 relative overflow-hidden" id="modules">
        <!-- Subtle background texture overlay from Tunisian farmland image -->
        <div class="absolute inset-0 opacity-[0.035] pointer-events-none mix-blend-multiply bg-cover bg-center"
          style="background-image: url(public/stitch/assets/images/parcelles.webp);"></div>
        <div class="max-w-7xl mx-auto px-gutter relative z-10">
          <!-- Section Header -->
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div class="max-w-2xl">
              <div
                class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-surface text-tertiary font-label-sm text-label-sm tracking-widest uppercase font-semibold mb-2.5 border border-outline-variant/30">
                Outils Exploitation
              </div>
              <h2 class="font-headline-lg text-[28px] sm:text-headline-lg text-primary tracking-tight mb-2">
                Une suite complète pour vos exploitations agricoles
              </h2>
              <p class="font-body-md text-body-md text-on-surface-variant">
                Chaque aspect de votre domaine réuni dans un cahier d’exploitation rigoureux et respectueux de nos sols
                méditerranéens.
              </p>
            </div>
            <div class="flex-shrink-0">
              <span
                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface text-on-surface-variant font-label-sm text-label-sm shadow-sm border border-outline-variant/30">
                <span class="material-symbols-outlined text-secondary text-[16px]">lock_clock</span>
                Accessible après connexion exploitant
              </span>
            </div>
          </div>
          <!-- 6 Core Modules Grid (Exact and Practical) -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Module 1: Parcelles et cultures -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Parcelles et cultures" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img alt="" loading="lazy"
                  src="public/stitch/assets/images/Panorama agricole sous les oliviers.png" /><span class="glow"></span>
              </div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-primary group-hover:bg-primary-container group-hover:text-on-primary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">map</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-primary font-medium">
                    Gestion des parcelles &amp; cultures
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Parcelles et cultures</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Gérez vos parcelles et vos cultures, consultez leurs informations, modifiez vos données, archivez vos
                  parcelles et cultures et visualisez vos statistiques agricoles.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Module parcellaire</span>
                <span
                  class="material-symbols-outlined text-primary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 2: Irrigation -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Irrigation" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Irrigation goutte-à-goutte dans un verger tunisien - Irrigation" loading="lazy"
                  src="public/stitch/assets/images/Irrigation goutte-à-goutte dans un verger tunisien.png" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-secondary group-hover:bg-secondary group-hover:text-on-secondary transition-colors">
                    <span class="material-symbols-outlined text-[24px]"
                      style="font-variation-settings: 'FILL' 1;">water</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-secondary font-medium">
                    Gestion hydrique
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Irrigation</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Créez et gérez vos plans d'irrigation, enregistrez vos arrosages, consultez l'historique et analysez
                  votre consommation d'eau.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Plans, arrosages et
                  statistiques</span>
                <span
                  class="material-symbols-outlined text-secondary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 3: Valorisation des résidus agricoles -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Valorisation des résidus agricoles" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Marché agricole méditerranéen ensoleillé - Valorisation des résidus agricoles" loading="lazy"
                  src="public/stitch/assets/images/Marché agricole méditerranéen ensoleillé.png" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-tertiary group-hover:bg-tertiary group-hover:text-on-tertiary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">recycling</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-tertiary font-medium">
                    Économie circulaire
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Valorisation des résidus agricoles
                </h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">Publiez des annonces de
                  résidus agricoles, découvrez les annonces disponibles et gérez les demandes envoyées et reçues entre
                  agriculteurs.</p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Circuits de
                  valorisation</span>
                <span
                  class="material-symbols-outlined text-tertiary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 4: Conseils écologiques -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Conseils écologiques" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Conseils agricoles au cœur de l’oliveraie - Conseils écologiques" loading="lazy"
                  src="public/stitch/assets/images/Conseils agricoles au cœur de l’oliveraie.png" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-secondary group-hover:bg-secondary group-hover:text-on-secondary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">menu_book</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-secondary font-medium">
                    Savoirs agronomiques
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Conseils écologiques</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Découvrez des articles et des conseils pratiques sur l'agriculture durable, la préservation des sols,
                  l'économie d'eau et la valorisation des ressources.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Articles et bonnes
                  pratiques</span>
                <span
                  class="material-symbols-outlined text-secondary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 5: Équipements agricoles -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Équipements agricoles" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Atelier agricole sous l’olivier - Équipements agricoles" loading="lazy"
                  src="public/stitch/assets/images/Atelier agricole sous l’olivier.png" /><span class="glow"></span>
              </div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-primary group-hover:bg-primary-container group-hover:text-on-primary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">precision_manufacturing</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-primary font-medium">
                    Maintenance &amp; Matériel
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Équipements agricoles</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">
                  Gérez vos équipements agricoles, suivez leur état, enregistrez les opérations de maintenance et
                  consultez leur historique d'entretien.
                </p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Gestion du parc
                  technique</span>
                <span
                  class="material-symbols-outlined text-primary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
            <!-- Module 6: Dépenses agricoles -->
            <div
              class="p-7 rounded-2xl bg-surface shadow-sm border border-outline-variant/30 lift flex flex-col justify-between group modcard reveal"
              data-module="Dépenses agricoles" role="link" tabindex="0">
              <div aria-hidden="true" class="modthumb"><img
                  alt="Gestion des dépenses agricoles au champ - Dépenses agricoles" loading="lazy"
                  src="public/stitch/assets/images/Gestion des dépenses agricoles au champ.png" /><span
                  class="glow"></span></div>
              <div>
                <div class="flex items-center justify-between gap-4 mb-5">
                  <div
                    class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-tertiary group-hover:bg-tertiary group-hover:text-on-tertiary transition-colors">
                    <span class="material-symbols-outlined text-[24px]">payments</span>
                  </div>
                  <span
                    class="px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container text-tertiary font-medium">
                    Gestion financière
                  </span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-primary mb-2.5">Dépenses agricoles</h3>
                <p class="font-body-md text-[14px] text-on-surface-variant leading-relaxed mb-6">Enregistrez et
                  organisez vos dépenses agricoles, consultez les totaux mensuels, filtrez vos dépenses et visualisez
                  les statistiques par catégorie.</p>
              </div>
              <div
                class="pt-3 bg-surface-container-low/70 -mx-7 -mb-7 px-7 py-3.5 rounded-b-2xl flex items-center justify-between border-t border-outline-variant/20">
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Dépenses et
                  statistiques</span>
                <span
                  class="material-symbols-outlined text-tertiary text-[20px] group-hover:translate-x-1 transition-transform">chevron_right</span>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 2: BOURSE DES RÉSIDUS & BIOMASSE (USING IMAGE_5 & REALISTIC BIOMASS LISTINGS) -->
      <section class="w-full bg-surface py-14 lg:py-16 relative" id="bourse">
        <div class="max-w-7xl mx-auto px-gutter">
          <!-- Section Header -->
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div class="max-w-2xl">
              <div
                class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-secondary-container/30 text-on-secondary-container font-label-sm text-label-sm uppercase tracking-widest font-semibold mb-2.5">
                Annonces agricoles • Accès libre
              </div>
              <h2 class="font-headline-lg text-[28px] sm:text-headline-lg text-primary tracking-tight mb-2">
                Découvrez les résidus agricoles disponibles
              </h2>
              <p class="font-body-md text-body-md text-on-surface-variant">
                Consultez les annonces de résidus agricoles publiées par des agriculteurs en Tunisie. Créez un compte
                pour envoyer des demandes et échanger avec les propriétaires des annonces.
              </p>
            </div>
            <div class="flex-shrink-0">
              <a class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-surface-container text-primary hover:bg-surface-container-high font-label-md text-label-md transition-all border border-outline-variant/30 font-semibold"
                data-path="annonces-agricoles" href="#bourse">
                <span>Parcourir toutes les annonces</span>
                <svg aria-hidden="true" class="inlineicon text-[18px]" viewbox="0 0 24 24">
                  <use href="public/stitch/assets/icons.svg#arrow-right"></use>
                </svg>
              </a>
            </div>
          </div>
          <!-- Annonces Cards (3 Items with authentic photography) -->
          <div aria-label="Rechercher dans les annonces" class="toolbar">
            <div class="barwrap">
              <div class="searchbox">
                <span class="material-symbols-outlined text-[20px] text-primary">search</span>
                <input aria-label="Rechercher annonces" data-search="annonces"
                  placeholder="Rechercher par mot-clé, région, résidu…" type="search" />
              </div>
              <div class="selectinput">
                <span class="material-symbols-outlined text-[18px] text-secondary">tune</span>
                <span>Filtre :</span>
                <select aria-label="Filtrer annonces" data-category="annonces">
                  <option value="">Tous les résidus</option>
                  <option value="grignon">Grignons d’olive</option>
                  <option value="olivier">Taille d’olivier</option>
                  <option value="paille">Paille &amp; fourrage</option>
                </select>
              </div>
              <div class="resultcount" data-count="annonces">
                <span class="dot"></span>
                <span class="countval">3 annonces actives</span>
              </div>
            </div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6" data-filter-grid="annonces">
            <!-- Card 1: Grignon d'olive (USING IMAGE_5) -->
            <div
              class="rounded-2xl bg-surface-container-low overflow-hidden shadow-sm border border-outline-variant/30 lift flex flex-col group listcard reveal"
              data-index="0" data-kind="annonces"
              data-title="Disponible immédiatement location_on Sahel (Sousse - Ksar Hellal) Grignons d'olive disponibles pour valorisation Quantité disponible : 45 Tonnes Usage préconisé : Compostage &amp; amendement Tarif unitaire 65 DT / Tonne north_east"
              tabindex="0">
              <div class="relative h-52 w-full overflow-hidden bg-surface-container">
                <img alt="Sacs de grignons d'olive et biomasse agricole pour compostage en Tunisie"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  data-alt="Sacs de grignons d'olive et biomasse agricole pour compostage en Tunisie" decoding="async"
                  loading="lazy" src="public/stitch/assets/images/residus-olivier.webp" />
                <span
                  class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full bg-secondary text-on-secondary font-label-sm text-[11px] font-semibold shadow-sm">
                  Disponible immédiatement
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between bg-surface">
                <div>
                  <div class="flex items-center gap-1.5 text-on-surface-variant font-body-sm text-body-sm mb-2">
                    <svg aria-hidden="true" class="inlineicon text-[16px] text-tertiary" viewbox="0 0 24 24">
                      <use href="public/stitch/assets/icons.svg#map-pin"></use>
                    </svg>
                    <span>Sahel (Sousse - Ksar Hellal)</span>
                  </div>
                  <h3 class="font-headline-sm text-[18px] text-primary leading-snug mb-3 font-semibold">
                    Grignons d'olive disponibles pour valorisation
                  </h3>
                  <div class="space-y-2 mb-5 text-[13px]">
                    <div class="flex items-center justify-between text-on-surface-variant">
                      <span>Quantité disponible :</span>
                      <span class="font-semibold text-primary">45 Tonnes</span>
                    </div>
                    <div class="flex items-center justify-between text-on-surface-variant">
                      <span>Usage préconisé :</span>
                      <span class="font-medium text-primary">Compostage &amp; amendement</span>
                    </div>
                  </div>
                </div>
                <div class="pt-3 border-t border-outline-variant/20 flex items-center justify-between">
                  <div>
                    <span class="block font-label-sm text-[10px] text-on-surface-variant uppercase tracking-wider">Tarif
                      unitaire</span>
                    <span class="font-headline-sm text-headline-sm text-primary font-bold">65 DT <span
                        class="text-body-sm font-normal text-on-surface-variant">/ Tonne</span></span>
                  </div>
                </div>
              </div>
            </div>
            <!-- Card 2: Broyat de taille d'oliviers -->
            <div
              class="rounded-2xl bg-surface-container-low overflow-hidden shadow-sm border border-outline-variant/30 lift flex flex-col group listcard reveal"
              data-index="1" data-kind="annonces"
              data-title="Disponible location_on Mornag (Ben Arous) Biomasse de taille d’oliviers &amp; broyat végétal sec Quantité disponible : 20 Tonnes Usage préconisé : Paillage (mulch) protecteur Tarif unitaire 40 DT / Tonne north_east"
              tabindex="0">
              <div class="relative h-52 w-full overflow-hidden bg-surface-container">
                <img alt="Broyat de sarments et branches d'oliviers pour paillage"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  data-alt="Broyat de sarments et branches d'oliviers pour paillage" decoding="async" loading="lazy"
                  src="public/stitch/assets/images/residus-vegetaux.webp" />
                <span
                  class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full bg-primary-container text-on-primary font-label-sm text-[11px] font-semibold shadow-sm">
                  Disponible
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between bg-surface">
                <div>
                  <div class="flex items-center gap-1.5 text-on-surface-variant font-body-sm text-body-sm mb-2">
                    <svg aria-hidden="true" class="inlineicon text-[16px] text-tertiary" viewbox="0 0 24 24">
                      <use href="public/stitch/assets/icons.svg#map-pin"></use>
                    </svg>
                    <span>Mornag (Ben Arous)</span>
                  </div>
                  <h3 class="font-headline-sm text-[18px] text-primary leading-snug mb-3 font-semibold">
                    Biomasse de taille d’oliviers &amp; broyat végétal sec
                  </h3>
                  <div class="space-y-2 mb-5 text-[13px]">
                    <div class="flex items-center justify-between text-on-surface-variant">
                      <span>Quantité disponible :</span>
                      <span class="font-semibold text-primary">20 Tonnes</span>
                    </div>
                    <div class="flex items-center justify-between text-on-surface-variant">
                      <span>Usage préconisé :</span>
                      <span class="font-medium text-primary">Paillage (mulch) protecteur</span>
                    </div>
                  </div>
                </div>
                <div class="pt-3 border-t border-outline-variant/20 flex items-center justify-between">
                  <div>
                    <span class="block font-label-sm text-[10px] text-on-surface-variant uppercase tracking-wider">Tarif
                      unitaire</span>
                    <span class="font-headline-sm text-headline-sm text-primary font-bold">40 DT <span
                        class="text-body-sm font-normal text-on-surface-variant">/ Tonne</span></span>
                  </div>
                </div>
              </div>
            </div>
            <!-- Card 3: Paille d'orge bottelée -->
            <div
              class="rounded-2xl bg-surface-container-low overflow-hidden shadow-sm border border-outline-variant/30 lift flex flex-col group listcard reveal"
              data-index="2" data-kind="annonces"
              data-title="Récolte récente location_on Béja / Medjez el-Bab Paille d'orge en bottes disponible Quantité disponible : 300 Balles Usage préconisé : Paillage maraîcher &amp; litière Tarif unitaire 4.5 DT / Balle north_east"
              tabindex="0">
              <div class="relative h-52 w-full overflow-hidden bg-surface-container">
                <img alt="Balles de paille d'orge biologique dans un hangar agricole méditerranéen"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  data-alt="Balles de paille d'orge biologique dans un hangar agricole méditerranéen" decoding="async"
                  loading="lazy" src="public/stitch/assets/images/paille-ble.webp" />
                <span
                  class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full bg-surface-container-highest text-primary font-label-sm text-[11px] font-semibold shadow-sm">
                  Récolte récente
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between bg-surface">
                <div>
                  <div class="flex items-center gap-1.5 text-on-surface-variant font-body-sm text-body-sm mb-2">
                    <svg aria-hidden="true" class="inlineicon text-[16px] text-tertiary" viewbox="0 0 24 24">
                      <use href="public/stitch/assets/icons.svg#map-pin"></use>
                    </svg>
                    <span>Béja / Medjez el-Bab</span>
                  </div>
                  <h3 class="font-headline-sm text-[18px] text-primary leading-snug mb-3 font-semibold">
                    Paille d'orge en bottes disponible
                  </h3>
                  <div class="space-y-2 mb-5 text-[13px]">
                    <div class="flex items-center justify-between text-on-surface-variant">
                      <span>Quantité disponible :</span>
                      <span class="font-semibold text-primary">300 Balles</span>
                    </div>
                    <div class="flex items-center justify-between text-on-surface-variant">
                      <span>Usage préconisé :</span>
                      <span class="font-medium text-primary">Paillage maraîcher &amp; litière</span>
                    </div>
                  </div>
                </div>
                <div class="pt-3 border-t border-outline-variant/20 flex items-center justify-between">
                  <div>
                    <span class="block font-label-sm text-[10px] text-on-surface-variant uppercase tracking-wider">Tarif
                      unitaire</span>
                    <span class="font-headline-sm text-headline-sm text-primary font-bold">4.5 DT <span
                        class="text-body-sm font-normal text-on-surface-variant">/ Balle</span></span>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="emptywrap" data-empty="annonces" hidden="">
            <div class="emptyicon">
              <span class="material-symbols-outlined text-[36px] text-primary">eco</span>
            </div>
            <h4 class="font-headline-sm text-[19px] text-primary font-bold mb-1">Aucune annonce trouvée</h4>
            <p class="font-body-md text-[13px] text-on-surface-variant max-w-md mx-auto mb-4">
              Aucun résidu ou sous-produit agricole ne correspond à votre recherche actuelle. Essayez d'autres mots-clés
              ou réinitialisez le filtre.
            </p>
            <button type="button" class="resetbtn"
              data-reset-search="annonces">
              <span class="material-symbols-outlined text-[16px]">restart_alt</span>
              <span>Réinitialiser les filtres</span>
            </button>
          </div>
          <p class="sampletag"><span aria-hidden="true">✦</span> Annonces de démonstration — informations, quantités
            et tarifs éventuels présentés à titre d'exemple.</p>
        </div>
      </section>
      <!-- SECTION 3: CONSEILS ÉCOLOGIQUES & FICHES PRATIQUES (USING IMAGE_6 FOR OLIVE FERTILIZATION) -->
      <section class="w-full bg-surface-container-low py-14 lg:py-16" id="guides">
        <div class="max-w-7xl mx-auto px-gutter">
          <!-- Section Header -->
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div class="max-w-2xl">
              <div
                class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-surface text-secondary font-label-sm text-label-sm uppercase tracking-widest font-semibold mb-2.5 border border-outline-variant/30">
                Conseils écologiques • Accès libre
              </div>
              <h2 class="font-headline-lg text-[28px] sm:text-headline-lg text-primary tracking-tight mb-2">
                Conseils et bonnes pratiques agricoles
              </h2>
              <p class="font-body-md text-body-md text-on-surface-variant">
                Découvrez des articles et des conseils pratiques pour adopter des méthodes agricoles plus respectueuses
                de l'environnement et mieux gérer vos ressources naturelles.
              </p>
            </div>
            <div class="flex-shrink-0">
              <a class="inline-flex items-center gap-2 font-label-md text-label-md text-primary hover:text-secondary transition-colors font-semibold"
                data-path="conseils-ecologiques" href="#guides">
                <span>Explorer l’ensemble des fiches</span>
                <svg aria-hidden="true" class="inlineicon text-[18px]" viewbox="0 0 24 24">
                  <use href="public/stitch/assets/icons.svg#arrow-right"></use>
                </svg>
              </a>
            </div>
          </div>
          <!-- Articles Preview Cards (3 Items with authentic photography) -->
          <div aria-label="Rechercher dans les conseils" class="toolbar">
            <div class="barwrap">
              <div class="searchbox">
                <span class="material-symbols-outlined text-[20px] text-primary">search</span>
                <input aria-label="Rechercher conseils" data-search="conseils"
                  placeholder="Rechercher par thématique, méthode, culture…" type="search" />
              </div>
              <div class="selectinput">
                <span class="material-symbols-outlined text-[18px] text-secondary">tune</span>
                <span>Filtre :</span>
                <select aria-label="Filtrer conseils" data-category="conseils">
                  <option value="">Tous les sujets</option>
                  <option value="sol">Sols vivants &amp; compost</option>
                  <option value="irrigation">Micro-irrigation &amp; eau</option>
                  <option value="couverture">Couverture &amp; non-labour</option>
                </select>
              </div>
              <div class="resultcount" data-count="conseils">
                <span class="dot"></span>
                <span class="countval">3 fiches disponibles</span>
              </div>
            </div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6" data-filter-grid="conseils">
            <!-- Article 1: Compostage des grignons d'olive -->
            <article
              class="bg-surface rounded-2xl overflow-hidden shadow-sm border border-outline-variant/30 lift flex flex-col group listcard reveal"
              data-index="0" data-kind="conseils"
              data-title="Fertilisation organique schedule 6 min de lecture • Terroirs Oléicoles Le compostage des résidus d'olive : bonnes pratiques pour les sols agricoles Découvrez comment valoriser les résidus d'olive grâce au compostage et améliorer progressivement la gestion de la matière organique des sols. Lire le protocole technique arrow_right_alt"
              tabindex="0">
              <div class="relative h-48 w-full overflow-hidden bg-surface-container">
                <img alt="Branche d'olivier aux olives fraîches et fertilisation organique"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  data-alt="Branche d'olivier aux olives fraîches et fertilisation organique" decoding="async"
                  loading="lazy" src="public/stitch/assets/images/Branche d’olivier aux olives fraîches.png" />
                <span
                  class="absolute top-3.5 left-3.5 px-3 py-1 rounded-md bg-surface/90 backdrop-blur-sm text-primary font-label-sm text-[11px] font-semibold border border-outline-variant/20">
                  Fertilisation organique
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between">
                <div>
                  <div class="flex items-center gap-3 text-body-sm text-[12px] text-on-surface-variant mb-2.5">
                    <span class="flex items-center gap-1 font-medium">
                      <svg aria-hidden="true" class="inlineicon text-[15px]" viewbox="0 0 24 24">
                        <use href="public/stitch/assets/icons.svg#clock"></use>
                      </svg>
                      6 min de lecture
                    </span>
                    <span>•</span>
                    <span class="text-tertiary font-semibold">Terroirs Oléicoles</span>
                  </div>
                  <h3
                    class="font-headline-sm text-[18px] text-primary leading-snug mb-2.5 group-hover:text-secondary transition-colors font-bold">
                    Le compostage des résidus d'olive : bonnes pratiques pour les sols agricoles
                  </h3>
                  <p class="font-body-sm text-[13px] text-on-surface-variant line-clamp-3 mb-5 leading-relaxed">
                    Découvrez comment valoriser les résidus d'olive grâce au compostage et améliorer progressivement la
                    gestion de la matière organique des sols.
                  </p>
                </div>
                <a class="inline-flex items-center gap-1.5 font-label-md text-label-md text-primary font-semibold group-hover:text-secondary group-hover:gap-2.5 transition-all"
                  data-open-card="true" data-path="conseils-ecologiques" href="#guides">
                  <span>Lire le protocole technique</span>
                  <svg aria-hidden="true" class="inlineicon text-[18px]" viewbox="0 0 24 24">
                    <use href="public/stitch/assets/icons.svg#arrow-right"></use>
                  </svg>
                </a>
              </div>
            </article>
            <!-- Article 2: Optimisation de la micro-irrigation -->
            <article
              class="bg-surface rounded-2xl overflow-hidden shadow-sm border border-outline-variant/30 lift flex flex-col group listcard reveal"
              data-index="1" data-kind="conseils"
              data-title="Gestion de l’eau schedule 8 min de lecture • Arboriculture &amp; Vergers Optimiser l'irrigation pour économiser l'eau Découvrez des conseils pour organiser les arrosages, limiter les pertes d'eau et adopter des pratiques d'irrigation plus responsables. Lire le guide hydrique arrow_right_alt"
              tabindex="0">
              <div class="relative h-48 w-full overflow-hidden bg-surface-container">
                <img alt="Lignes de goutte-à-goutte et gestion de l'eau en arboriculture"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  data-alt="Lignes de goutte-à-goutte et gestion de l'eau en arboriculture" decoding="async"
                  loading="lazy" src="public/stitch/assets/images/Irrigation goutte-à-goutte dans un verger tunisien.png" />
                <span
                  class="absolute top-3.5 left-3.5 px-3 py-1 rounded-md bg-surface/90 backdrop-blur-sm text-secondary font-label-sm text-[11px] font-semibold border border-outline-variant/20">
                  Gestion de l’eau
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between">
                <div>
                  <div class="flex items-center gap-3 text-body-sm text-[12px] text-on-surface-variant mb-2.5">
                    <span class="flex items-center gap-1 font-medium">
                      <svg aria-hidden="true" class="inlineicon text-[15px]" viewbox="0 0 24 24">
                        <use href="public/stitch/assets/icons.svg#clock"></use>
                      </svg>
                      8 min de lecture
                    </span>
                    <span>•</span>
                    <span class="text-secondary font-semibold">Arboriculture &amp; Vergers</span>
                  </div>
                  <h3
                    class="font-headline-sm text-[18px] text-primary leading-snug mb-2.5 group-hover:text-secondary transition-colors font-bold">
                    Optimiser l'irrigation pour économiser l'eau
                  </h3>
                  <p class="font-body-sm text-[13px] text-on-surface-variant line-clamp-3 mb-5 leading-relaxed">
                    Découvrez des conseils pour organiser les arrosages, limiter les pertes d'eau et adopter des
                    pratiques d'irrigation plus responsables.
                  </p>
                </div>
                <a class="inline-flex items-center gap-1.5 font-label-md text-label-md text-primary font-semibold group-hover:text-secondary group-hover:gap-2.5 transition-all"
                  data-open-card="true" data-path="conseils-ecologiques" href="#guides">
                  <span>Lire le guide hydrique</span>
                  <svg aria-hidden="true" class="inlineicon text-[18px]" viewbox="0 0 24 24">
                    <use href="public/stitch/assets/icons.svg#arrow-right"></use>
                  </svg>
                </a>
              </div>
            </article>
            <!-- Article 3: Couverture végétale et sols vivants -->
            <article
              class="bg-surface rounded-2xl overflow-hidden shadow-sm border border-outline-variant/30 lift flex flex-col group listcard reveal"
              data-index="2" data-kind="conseils"
              data-title="Santé des sols schedule 5 min de lecture • Régénération Terres Protéger les sols agricoles grâce à la couverture végétale Découvrez le rôle de la couverture végétale dans la protection des sols et les précautions à prendre selon les conditions agricoles. Découvrir la fiche agronomique arrow_right_alt"
              tabindex="0">
              <div class="relative h-48 w-full overflow-hidden bg-surface-container">
                <img alt="Couverture végétale sous oliveraie pour rétention d'humidité"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  data-alt="Couverture végétale sous oliveraie pour rétention d'humidité" decoding="async"
                  loading="lazy" src="public/stitch/assets/images/conseil-couvert.webp" />
                <span
                  class="absolute top-3.5 left-3.5 px-3 py-1 rounded-md bg-surface/90 backdrop-blur-sm text-tertiary font-label-sm text-[11px] font-semibold border border-outline-variant/20">
                  Santé des sols
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between">
                <div>
                  <div class="flex items-center gap-3 text-body-sm text-[12px] text-on-surface-variant mb-2.5">
                    <span class="flex items-center gap-1 font-medium">
                      <svg aria-hidden="true" class="inlineicon text-[15px]" viewbox="0 0 24 24">
                        <use href="public/stitch/assets/icons.svg#clock"></use>
                      </svg>
                      5 min de lecture
                    </span>
                    <span>•</span>
                    <span class="text-primary font-semibold">Régénération Terres</span>
                  </div>
                  <h3
                    class="font-headline-sm text-[18px] text-primary leading-snug mb-2.5 group-hover:text-secondary transition-colors font-bold">
                    Protéger les sols agricoles grâce à la couverture végétale
                  </h3>
                  <p class="font-body-sm text-[13px] text-on-surface-variant line-clamp-3 mb-5 leading-relaxed">
                    Découvrez le rôle de la couverture végétale dans la protection des sols et les précautions à prendre
                    selon les conditions agricoles.
                  </p>
                </div>
                <a class="inline-flex items-center gap-1.5 font-label-md text-label-md text-primary font-semibold group-hover:text-secondary group-hover:gap-2.5 transition-all"
                  data-open-card="true" data-path="conseils-ecologiques" href="#guides">
                  <span>Découvrir la fiche agronomique</span>
                  <svg aria-hidden="true" class="inlineicon text-[18px]" viewbox="0 0 24 24">
                    <use href="public/stitch/assets/icons.svg#arrow-right"></use>
                  </svg>
                </a>
              </div>
            </article>
          </div>
          <div class="emptywrap" data-empty="conseils" hidden="">
            <div class="emptyicon">
              <span class="material-symbols-outlined text-[36px] text-primary">menu_book</span>
            </div>
            <h4 class="font-headline-sm text-[19px] text-primary font-bold mb-1">Aucune fiche agroécologique trouvée
            </h4>
            <p class="font-body-md text-[13px] text-on-surface-variant max-w-md mx-auto mb-4">
              Aucun guide technique ne correspond aux critères saisis. Vous pouvez explorer d'autres thématiques ou
              réinitialiser.
            </p>
            <button type="button" class="resetbtn"
              data-reset-search="conseils">
              <span class="material-symbols-outlined text-[16px]">restart_alt</span>
              <span>Réinitialiser les filtres</span>
            </button>
          </div>
        </div>
      </section>
      <!-- SECTION 4: POURQUOI PILOTER VOTRE DOMAINE AVEC AGRIGREEN ? (ATMOSPHERIC BACKGROUND ACCENTS) -->
      <section class="w-full bg-surface py-14 lg:py-16 relative overflow-hidden immersive"
        id="apropos">
        <div class="max-w-7xl mx-auto px-gutter relative z-10">
          <div class="text-center max-w-3xl mx-auto mb-12">
            <span
              class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-surface-container text-tertiary font-label-sm text-label-sm uppercase tracking-widest font-semibold mb-2.5 border border-outline-variant/30">
              Valeur Ajoutée Terroirs
            </span>
            <h2 class="font-headline-lg text-[28px] sm:text-headline-lg text-primary tracking-tight mb-3">
              Pourquoi piloter votre domaine avec AgriGreen ?
            </h2>
            <p class="font-body-lg text-[16px] sm:text-body-lg text-on-surface-variant">
              AgriGreen accompagne les agriculteurs tunisiens dans la gestion quotidienne de leurs activités grâce à des
              outils simples, accessibles et organisés autour de six modules complémentaires.
            </p>
          </div>
          <!-- Atmospheric Panorama Preview Panel (IMAGE_9: Tunisian orchards & basin) -->
          <div
            class="relative w-full rounded-2xl overflow-hidden mb-10 shadow-sm border border-outline-variant/30 h-44 sm:h-56">
            <img alt="Paysage agricole tunisien ensoleillé" class="w-full h-full object-cover"
              data-alt="Paysage agricole tunisien ensoleillé" decoding="async" loading="lazy"
              src="public/stitch/assets/images/Paysage agricole tunisien ensoleillé.png" />
            <div
              class="absolute inset-0 bg-gradient-to-r from-primary/85 via-primary/60 to-transparent flex items-center">
              <div class="px-6 sm:px-10 max-w-xl text-left">
                <span
                  class="inline-block font-label-sm text-secondary-fixed text-[11px] uppercase tracking-wider font-bold mb-1">
                  Enracinement Tunisien
                </span>
                <p class="font-headline-sm text-white text-[18px] sm:text-[22px] font-semibold leading-snug">
                  Une plateforme conçue pour accompagner les exploitations agricoles à travers toute la Tunisie.
                </p>
              </div>
            </div>
          </div>
          <!-- 4 Key Pillar Cards -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Carte agricole et climatique de Tunisie" class="w-full h-full object-cover" loading="lazy"
                    src="public/stitch/assets/images/Carte agricole et climatique de Tunisie.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Spécificité tunisienne</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Une plateforme en français pensée pour les besoins des agriculteurs tunisiens et l'organisation de
                  leurs activités agricoles.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-secondary"></span>
                <span class="font-label-sm text-[10px] text-secondary uppercase font-bold tracking-wider">Pensé pour la
                  Tunisie</span>
              </div>
            </div>
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Emblème circulaire de gestion de l’eau" class="w-full h-full object-cover" loading="lazy"
                    src="public/stitch/assets/images/Emblème circulaire de gestion de l’eau.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Maîtrise de l’eau</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Planifiez vos irrigations, enregistrez vos arrosages et consultez les historiques et statistiques de
                  consommation d'eau.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-secondary"></span>
                <span class="font-label-sm text-[10px] text-secondary uppercase font-bold tracking-wider">Ressource
                  vitale</span>
              </div>
            </div>
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Recyclage circulaire des résidus agricoles" class="w-full h-full object-cover"
                    loading="lazy" src="public/stitch/assets/images/Recyclage circulaire des résidus agricoles.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Valorisation locale</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Publiez vos annonces de résidus agricoles, consultez les offres disponibles et gérez les demandes
                  d'échange entre agriculteurs.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-tertiary"></span>
                <span class="font-label-sm text-[10px] text-tertiary uppercase font-bold tracking-wider">Économie
                  circulaire</span>
              </div>
            </div>
            <div
              class="p-6 rounded-2xl bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-all lift flex flex-col justify-between">
              <div>
                <div class="w-11 h-11 rounded-xl overflow-hidden mb-4 shadow-sm">
                  <img alt="Gestion financière agricole en 3D" class="w-full h-full object-cover" loading="lazy"
                    src="public/stitch/assets/images/Gestion financière agricole en 3D.png" />
                </div>
                <h3 class="font-headline-sm text-[18px] text-primary mb-2 font-bold">Clarté comptable</h3>
                <p class="font-body-sm text-[13px] text-on-surface-variant leading-relaxed">
                  Centralisez vos dépenses agricoles, suivez les montants par catégorie et consultez vos totaux mensuels
                  et statistiques.
                </p>
              </div>
              <div class="mt-5 flex items-center gap-2">
                <span class="w-5 h-1 rounded-full bg-primary"></span>
                <span class="font-label-sm text-[10px] text-primary uppercase font-bold tracking-wider">Gestion
                  saine</span>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- SECTION 5: BANNIÈRE D'APPEL À L'ACTION (CTA REGISTRATION - NO HUMANS, BOTANICAL TEXTURE) -->
      <section class="w-full bg-surface pb-16 lg:pb-20 signupbox" id="rejoindre">
        <div class="max-w-7xl mx-auto px-gutter">
          <div
            class="relative w-full rounded-3xl bg-primary-container p-8 sm:p-12 lg:p-16 overflow-hidden shadow-xl text-center text-on-primary border border-primary-container/80">
            <!-- Ambient botanical glow overlays -->
            <div class="absolute -top-32 -left-32 w-80 h-80 rounded-full bg-secondary/20 blur-3xl pointer-events-none">
            </div>
            <div
              class="absolute -bottom-32 -right-32 w-80 h-80 rounded-full bg-tertiary/20 blur-3xl pointer-events-none">
            </div>
            <div
              class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(111,251,190,0.08)_0%,_transparent_70%)] pointer-events-none">
            </div>
            <div class="relative z-10 max-w-3xl mx-auto flex flex-col items-center">
              <!-- Subtle Emblem watermark in the CTA -->
              <div class="w-14 h-14 mb-4 opacity-90 transition-transform hover:scale-105">
                <img alt="Emblème circulaire éco-agricole tunisien"
                  class="w-full h-full object-contain filter drop-shadow" decoding="async" loading="lazy"
                  src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" />
              </div>
              <div
                class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-surface/10 text-on-primary font-label-sm text-label-sm uppercase tracking-wider mb-4 border border-white/10">
                <span class="w-1.5 h-1.5 rounded-full bg-secondary-fixed"></span>
                Un espace personnel pour chaque agriculteur
              </div>
              <h2
                class="font-headline-lg text-[26px] sm:text-[36px] lg:text-[42px] lg:leading-tight font-medium tracking-tight mb-4">
                Rejoignez la nouvelle ère de l’agriculture tunisienne durable
              </h2>
              <p
                class="font-body-lg text-[15px] sm:text-body-lg text-on-primary-container max-w-2xl mb-8 leading-relaxed">
                Créez votre compte agriculteur pour accéder à votre espace personnel et aux six modules AgriGreen. Les
                visiteurs peuvent consulter librement les annonces agricoles et les conseils écologiques sans créer de
                compte.
              </p>
              <div class="flex flex-col sm:flex-row items-center justify-center gap-4 w-full max-w-lg">
                <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-5 py-2.5 rounded-lg bg-secondary hover:bg-primary-container text-on-primary font-label-md text-label-md shadow-[0_3px_10px_rgba(0,108,73,0.18)] hover:shadow-[0_5px_16px_rgba(0,108,73,0.25)] transition-all font-semibold"
                  data-path="inscription" href="<?= route('inscription') ?>">
                  <span class="material-symbols-outlined text-[20px]">person_add</span>
                  <span>Créer un compte exploitant</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
                <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-3.5 py-2 rounded-lg text-on-primary hover:text-secondary-fixed hover:bg-surface/10 font-label-md text-label-md transition-colors"
                  data-path="connexion" href="<?= route('connexion') ?>">
                  <span class="material-symbols-outlined text-[20px]">login</span>
                  <span>Accéder à l’espace membre</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
