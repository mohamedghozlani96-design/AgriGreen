<header
    class="fixed top-0 left-0 right-0 w-full z-50 bg-surface/90 backdrop-blur-xl border-b border-surface-container-high/60 shadow-[0_1px_8px_rgba(0,0,0,0.03)]"
    id="header">
    <div class="h-20 max-w-7xl mx-auto px-gutter flex items-center justify-between">
      <!-- Brand Logo block with official emblem -->
      <a class="flex items-center gap-3.5 group" href="#accueil">
        <div class="relative w-11 h-11 flex-shrink-0 transition-transform group-hover:scale-105 duration-200">
          <img alt="AgriGreen Tunisie - Emblème officiel" class="h-11 w-11 object-contain drop-shadow-sm"
            decoding="async" loading="eager" src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" />
        </div>
        <div class="flex flex-col">
          <span
            class="font-headline-md text-[24px] sm:text-headline-md text-primary font-bold tracking-tight leading-none">AgriGreen</span>
          <span
            class="font-label-sm text-[11px] text-tertiary tracking-widest uppercase mt-0.5 font-semibold">Agriculture
            durable en Tunisie</span>
        </div>
      </a>
      <!-- Primary Navigation Links -->
      <nav class="hidden lg:flex items-center gap-1.5"
        data-active-classes="text-primary font-bold bg-surface-container px-space-md py-space-xs rounded-lg"
        id="nav">
        <a <?= $page === "accueil" ? 'aria-current="page"' : '' ?>
          class="transition-colors text-primary font-bold bg-surface-container px-3.5 py-1.5 rounded-lg text-label-md"
          data-path="accueil" href="#accueil">Accueil</a>
        <a class="text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="annonces-agricoles" href="#bourse">Annonces agricoles</a>
        <a class="text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="conseils-ecologiques" href="#guides">Conseils écologiques</a>
        <a class="text-on-surface-variant hover:text-primary hover:bg-surface-container-low px-3 py-1.5 rounded-lg transition-colors font-label-md text-label-md"
          data-path="a-propos" href="#apropos">À propos</a>
      </nav>
      <!-- Navigation Actions (NO human/person icon) -->
      <div class="flex items-center gap-3">
        <a class="text-primary hover:text-secondary px-3.5 py-2 rounded-lg font-label-md text-label-md transition-colors"
          data-path="connexion" href="<?= route('connexion') ?>">
          Se connecter
        </a>
        <a class="inline-flex items-center gap-2 font-label-md text-label-md text-on-primary bg-secondary hover:bg-primary-container px-5 py-2.5 rounded-lg shadow-[0_3px_10px_rgba(0,108,73,0.18)] hover:shadow-[0_5px_16px_rgba(0,108,73,0.25)] transition-all font-semibold"
          data-path="inscription" href="<?= route('inscription') ?>">
          <span>S'inscrire</span>
          <span class="material-symbols-outlined text-[17px]">eco</span>
        </a>
        <button aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"
          class="togglebtn" id="toggle" type="button"><svg aria-hidden="true" viewbox="0 0 24 24">
            <path d="M4 7h16M4 12h16M4 17h16"></path>
          </svg></button>
      </div>
    </div>
    <nav aria-label="Navigation mobile" class="mobilenav" hidden="" id="menu">
      <a href="#accueil">Accueil</a><a href="#bourse">Annonces agricoles</a><a href="#guides">Conseils
        écologiques</a><a href="#apropos">À propos</a>
      <a href="<?= route('connexion') ?>">Se connecter</a><a class="mobilesignup" href="<?= route('inscription') ?>">S'inscrire</a>
    </nav>
  </header>
