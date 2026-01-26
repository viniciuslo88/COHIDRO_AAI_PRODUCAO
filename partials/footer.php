        <!-- Rodapé movido para fora do main -->
        </main>
      </div>
    </div>

        <footer class="coh-footer mt-auto text-center text-secondary small py-2" style="border-top: 1px solid var(--bs-border-color);">
          <div class="container-fluid">
            COHIDRO · Todos os direitos reservados
            <br>Desenvolvido por <a href="https://cortex360.com.br/" target="_blank" style="color: inherit; text-decoration: none;">Cortex360º</a>
          </div>
        </footer>

    <style>
      html, body { height: 100%; }
      body {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
      }
      main { flex: 1 0 auto; }
      footer { flex-shrink: 0; }
    </style>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <script>
      // Alternar tema claro/escuro usando data-bs-theme no <html>
      (function() {
        const html = document.documentElement;
        const btn = document.getElementById('themeToggle');
        const iconSun = '<i class="bi bi-sun"></i>';
        const iconMoon = '<i class="bi bi-moon"></i>';
        const saved = localStorage.getItem('theme-bs');
        if (saved) html.setAttribute('data-bs-theme', saved);
        if (btn) {
          const updateIcon = () => {
            const isDark = html.getAttribute('data-bs-theme') === 'dark';
            btn.innerHTML = isDark ? iconSun : iconMoon;
          };
          updateIcon();
          btn.addEventListener('click', () => {
            const isDark = html.getAttribute('data-bs-theme') === 'dark';
            const next = isDark ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', next);
            localStorage.setItem('theme-bs', next);
            updateIcon();
          });
        }
      })();
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
  </body>
</html>
