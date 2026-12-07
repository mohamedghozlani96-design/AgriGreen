<footer class="w-full bg-surface-container-low border-t border-outline-variant/30 pt-12 pb-10 stitchfooter">

    <div class="max-w-7xl mx-auto px-gutter grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 lg:gap-10">

      <!-- Brand column with official emblem -->

      <div class="lg:col-span-2 flex flex-col gap-4">

        <div class="flex items-center gap-3">

          <img alt="AgriGreen Logo" class="h-10 w-10 object-contain drop-shadow-sm" decoding="async" loading="lazy"

            src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" />

          <div class="flex flex-col">

            <span class="font-headline-md text-[22px] text-primary tracking-tight font-bold">AgriGreen</span>

            <span class="font-label-sm text-[10px] text-tertiary tracking-widest uppercase font-semibold">Agriculture

              durable en Tunisie</span>

          </div>

        </div>

        <p class="font-body-md text-[14px] text-on-surface-variant max-w-md leading-relaxed">

          AgriGreen est une plateforme tunisienne de gestion agricole durable. Elle accompagne les agriculteurs dans

          l'organisation de leurs parcelles, la gestion de l'irrigation, la valorisation des résidus, le suivi des

          équipements et des dépenses, ainsi que l'accès aux conseils écologiques.

        </p>

        <div class="flex flex-wrap items-center gap-1.5 mt-1">

          <span

            class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label-sm text-[10px] bg-surface-container text-secondary font-semibold border border-outline-variant/20">PARCELLES</span>

          <span

            class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label-sm text-[10px] bg-surface-container text-secondary font-semibold border border-outline-variant/20">IRRIGATION</span>

          <span

            class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label-sm text-[10px] bg-surface-container text-secondary font-semibold border border-outline-variant/20">RÉSIDUS

            AGRICOLES</span>

          <span

            class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label-sm text-[10px] bg-surface-container text-secondary font-semibold border border-outline-variant/20">DÉPENSES</span>

        </div>

      </div>

      <!-- Navigation links -->

      <div class="flex flex-col gap-3">

        <h4 class="font-label-md text-label-md uppercase tracking-wider text-primary font-bold">Navigation</h4>

        <ul class="flex flex-col gap-2 font-body-sm text-[13px] text-on-surface-variant">

          <li><a class="hover:text-primary transition-colors" data-path="accueil" href="#accueil">Accueil</a></li>

          <li><a class="hover:text-primary transition-colors" data-path="annonces-agricoles"

              href="#bourse">Annonces agricoles</a></li>

          <li><a class="hover:text-primary transition-colors" data-path="conseils-ecologiques"

              href="#guides">Conseils écologiques</a></li>

          <li><a class="hover:text-primary transition-colors" data-path="a-propos" href="#apropos">À propos

              du projet</a></li>

        <li><a class="hover:text-primary transition-colors" href="<?= route('agriculteur') ?>">Espace agriculteur · démo</a></li>
          <li><a class="hover:text-primary transition-colors" href="<?= route('admin') ?>">Administration · démo</a></li>
        </ul>

      </div>

      <!-- Modules Agricoles -->

      <div class="flex flex-col gap-3">

        <h4 class="font-label-md text-label-md uppercase tracking-wider text-primary font-bold">Modules Agricoles</h4>

        <ul class="flex flex-col gap-2 font-body-sm text-[13px] text-on-surface-variant">

          <li>Parcelles et cultures</li>

          <li>Gestion de l'irrigation</li>

          <li>Valorisation des résidus</li>

          <li>Conseils écologiques</li>

          <li>Équipements agricoles</li>

          <li>Dépenses agricoles</li>

        </ul>

      </div>

      <!-- Ressources & Légal -->

      <div class="flex flex-col gap-3">

        <h4 class="font-label-md text-label-md uppercase tracking-wider text-primary font-bold">Ressources</h4>

        <ul class="flex flex-col gap-2 font-body-sm text-[13px] text-on-surface-variant">

          <li><a class="hover:text-primary transition-colors" data-path="annonces-agricoles"

              href="#bourse">Annonces agricoles</a></li>

          <li><a class="hover:text-primary transition-colors" data-path="conseils-ecologiques"

              href="#guides">Conseils écologiques</a></li>

          <li><a class="hover:text-primary transition-colors"

              data-info="Cette rubrique sera ajoutée lors de l’intégration de la plateforme."

              data-path="mentions-legales" href="#information">Mentions légales</a></li>

          <li><a class="hover:text-primary transition-colors"

              data-info="Cette rubrique sera ajoutée lors de l’intégration de la plateforme."

              data-path="confidentialite" href="#information">Politique de confidentialité</a></li>

          <li><a class="hover:text-primary transition-colors"

              data-info="Cette rubrique sera ajoutée lors de l’intégration de la plateforme." data-path="charte-ethique"

              href="#information">Charte agroécologique</a></li>

        </ul>

      </div>

    </div>

    <!-- Bottom Bar -->

    <div

      class="max-w-7xl mx-auto px-gutter mt-10 pt-6 border-t border-outline-variant/20 flex flex-col sm:flex-row items-center justify-between gap-4 text-on-surface-variant font-body-sm text-[12px]">

      <p class="text-center sm:text-left">Plateforme dédiée aux agriculteurs et acteurs agroécologiques tunisiens. Tous

        droits réservés © 2026 AgriGreen Tunisie.</p>

      <div class="flex items-center gap-6">

        <a class="hover:text-primary transition-colors"

          data-info="Cette rubrique sera ajoutée lors de l’intégration de la plateforme." data-path="mentions-legales"

          href="#information">Mentions légales</a>

        <a class="hover:text-primary transition-colors"

          data-info="Cette rubrique sera ajoutée lors de l’intégration de la plateforme." data-path="confidentialite"

          href="#information">Confidentialité</a>

      </div>

    </div>

  </footer>

  <div class="siteoverlay" hidden="" id="overlay">

    <div class="backdrop" data-close-overlay=""></div>

    <section aria-labelledby="overlay-title" aria-modal="true" class="dialogbox" role="dialog"><button

        aria-label="Fermer" class="closebtn" data-close-overlay="" type="button"><span

          class="material-symbols-outlined text-[20px]">close</span></button>

      <div id="modal"></div>

    </section>

  </div>

  <div aria-live="polite" class="toastbox" hidden="" id="toast" role="status"></div><button

    aria-label="Revenir en haut" class="totopbtn" id="totop" type="button">↑</button>
