// 補助用 JS：WASD 迷宮移動 + マウス視点操作 + Pointer Lock を維持したままの No-clip ワープ
(function () {
  const root = document.documentElement;
  const viewport = document.getElementById("viewport");
  const world = document.getElementById("world");
  const form = document.getElementById("explore-form");
  const btn = document.getElementById("btn-explore");
  const hudPanel = document.getElementById("hud-panel");
  const toggleBtn = document.getElementById("btn-toggle");
  const coordsHud = document.getElementById("coords-hud");

  let maze = JSON.parse(viewport.dataset.maze || "{}");
  let camX = 0;
  let camZ = 0;
  let camYaw = 0;
  let camPitch = 0;
  let stepPhase = 0;
  let warping = false;
  let dragging = false;
  let modalOpen = false;
  let terminalCooldownUntil = 0;
  const keys = new Set();

  const gameModal = document.getElementById("game-modal");
  const gameIframe = document.getElementById("game-iframe");
  const gameTitle = document.getElementById("game-modal-title");
  const gameExt = document.getElementById("game-modal-ext");
  const gameClose = document.getElementById("game-modal-close");

  function openTerminal(term) {
    if (modalOpen || !gameModal || !gameIframe) return;
    modalOpen = true;
    dragging = false;
    keys.clear();
    if (document.pointerLockElement) {
      document.exitPointerLock();
    }
    if (gameTitle) gameTitle.textContent = `${term.name} — ${term.desc}`;
    if (gameExt) gameExt.href = term.url;
    gameIframe.src = term.url;
    gameModal.classList.remove("hidden");
  }

  function closeTerminal() {
    if (!modalOpen || !gameModal || !gameIframe) return;
    modalOpen = false;
    terminalCooldownUntil = performance.now() + 3000;
    gameModal.classList.add("hidden");
    gameIframe.src = "about:blank";
  }

  if (gameClose) {
    gameClose.addEventListener("click", closeTerminal);
  }
  window.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && modalOpen) {
      closeTerminal();
    }
  });

  function resetToStart() {
    const cs = maze.cellSize || 340;
    camX = (maze.start.c + 0.5) * cs;
    camZ = (maze.start.r + 0.5) * cs;
    camPitch = 0;
    applyCamera();
  }

  // Pointer Lock を解除せずに fetch で次の空間＆迷宮へシームレス遷移
  async function warpToNextSpace() {
    if (warping) return;
    warping = true;
    document.body.classList.add("is-warping");
    if (btn) {
      btn.disabled = true;
      btn.textContent = "No-clipping...";
    }

    try {
      const res = await fetch("api_space.php?t=" + Date.now());
      const data = await res.json();
      if (data && data.ok) {
        maze = data.maze;
        world.innerHTML = data.mazeHtml;
        if (maze.biome) {
          document.body.dataset.biome = maze.biome.id;
          const bHud = document.getElementById("biome-hud");
          if (bHud) bHud.textContent = maze.biome.name;
        }

        // HUD を安全にテキスト更新（textContent のみ使用）
        const clsEl = document.getElementById("hud-class");
        if (clsEl) {
          clsEl.textContent = data.status.class;
          clsEl.className = "badge tone-" + data.status.tone;
        }
        const metaEl = document.getElementById("hud-meta");
        if (metaEl) metaEl.textContent = `HUM: ${data.status.humHz} / STABILITY: ${data.status.stability}`;
        const titleEl = document.getElementById("hud-title");
        if (titleEl) titleEl.textContent = data.entry.title;
        const subEl = document.getElementById("hud-sub");
        if (subEl) subEl.textContent = data.status.description;
        const extEl = document.getElementById("hud-extract");
        if (extEl) extEl.textContent = data.entry.extract;
        const srcEl = document.getElementById("hud-sources");
        if (srcEl) srcEl.textContent = `TEXT: ${data.entry.source} / VISUAL: ${data.bg.source}`;

        resetToStart();
      }
    } catch (e) {
      // 通信失敗時は通常リロードにフォールバック
      if (form) form.submit();
      return;
    } finally {
      setTimeout(() => {
        document.body.classList.remove("is-warping");
        if (btn) {
          btn.disabled = false;
          btn.textContent = "別の空間へ (No-clip)";
        }
        warping = false;
      }, 280);
    }
  }

  function applyCamera() {
    root.style.setProperty("--cam-x", camX.toFixed(1) + "px");
    root.style.setProperty("--cam-z", camZ.toFixed(1) + "px");
    root.style.setProperty("--cam-yaw", camYaw.toFixed(1) + "deg");
    root.style.setProperty("--cam-pitch", camPitch.toFixed(1) + "deg");
    root.style.setProperty("--cam-bob", (Math.sin(stepPhase) * 5).toFixed(1) + "px");

    const cs = maze.cellSize || 340;
    const ex = (maze.exit.c + 0.5) * cs;
    const ez = (maze.exit.r + 0.5) * cs;
    const distPx = Math.hypot(ex - camX, ez - camZ);

    if (coordsHud) {
      const meters = (distPx / 70).toFixed(1);
      coordsHud.textContent = `EXIT SIGNAL: ${meters}m | YAW: ${Math.round(((camYaw % 360) + 360) % 360)}°`;
    }

    // EXIT 扉に触れたら Pointer Lock を維持したまま次の空間へワープ
    if (!warping && !modalOpen && distPx < 85) {
      warpToNextSpace();
      return;
    }

    // ゲーム端末に近づいたら自動でモーダルを起動
    if (!warping && !modalOpen && performance.now() > terminalCooldownUntil) {
      for (const t of maze.terminals || []) {
        const tx = (t.c + 0.5) * cs;
        const tz = (t.r + 0.5) * cs;
        if (Math.hypot(tx - camX, tz - camZ) < 92) {
          openTerminal(t);
          break;
        }
      }
    }
  }

  // 迷宮の壁・柱との当たり判定（壁沿いに滑れるように X / Z を別々に判定）
  function canStand(x, z) {
    const cs = maze.cellSize || 340;
    const margin = 52;
    const maxW = maze.cols * cs;
    const maxD = maze.rows * cs;
    if (x < margin || x > maxW - margin || z < margin || z > maxD - margin) {
      return false;
    }

    const c = Math.floor(x / cs);
    const r = Math.floor(z / cs);
    const cell = maze.grid?.[r]?.[c];
    if (!cell) return false;

    const lx = x - c * cs;
    const lz = z - r * cs;

    if (cell.N && lz < margin) return false;
    if (cell.S && lz > cs - margin) return false;
    if (cell.W && lx < margin) return false;
    if (cell.E && lx > cs - margin) return false;

    // 隣接マスの角（壁の端点）へのめり込み防止
    const nearW = lx < margin;
    const nearE = lx > cs - margin;
    const nearN = lz < margin;
    const nearS = lz > cs - margin;
    if (nearN && nearW && (maze.grid?.[r - 1]?.[c]?.W || maze.grid?.[r]?.[c - 1]?.N)) return false;
    if (nearN && nearE && (maze.grid?.[r - 1]?.[c]?.E || maze.grid?.[r]?.[c + 1]?.N)) return false;
    if (nearS && nearW && (maze.grid?.[r + 1]?.[c]?.W || maze.grid?.[r]?.[c - 1]?.S)) return false;
    if (nearS && nearE && (maze.grid?.[r + 1]?.[c]?.E || maze.grid?.[r]?.[c + 1]?.S)) return false;

    // 柱との当たり判定
    for (const p of maze.pillars || []) {
      if (p.r === r && p.c === c) {
        const px = (p.c + 0.5) * cs;
        const pz = (p.r + 0.5) * cs;
        if (Math.hypot(x - px, z - pz) < 62) {
          return false;
        }
      }
    }
    return true;
  }

  function applyDeltaMove(forwardAxis, strafeAxis, dt) {
    if (warping || modalOpen) return;
    if (forwardAxis === 0 && strafeAxis === 0) return;

    const len = Math.hypot(forwardAxis, strafeAxis);
    const f = forwardAxis / len;
    const s = strafeAxis / len;
    const rad = (camYaw * Math.PI) / 180;
    const dist = 420 * dt; // フレームレート非依存（420px/秒）

    const dx = (Math.sin(rad) * f + Math.cos(rad) * s) * dist;
    const dz = (-Math.cos(rad) * f + Math.sin(rad) * s) * dist;

    let moved = false;
    if (canStand(camX + dx, camZ)) {
      camX += dx;
      moved = true;
    }
    if (canStand(camX, camZ + dz)) {
      camZ += dz;
      moved = true;
    }
    if (moved) {
      stepPhase += 13 * dt;
      applyCamera();
    }
  }

  function moveStep(dir) {
    if (dir === "forward") applyDeltaMove(1, 0, 0.04);
    else if (dir === "backward") applyDeltaMove(-1, 0, 0.04);
    else if (dir === "left") applyDeltaMove(0, -1, 0.04);
    else if (dir === "right") applyDeltaMove(0, 1, 0.04);
  }

  // マウス視点操作
  viewport.addEventListener("click", () => {
    if (modalOpen) return;
    if (!document.pointerLockElement && viewport.requestPointerLock) {
      Promise.resolve(viewport.requestPointerLock()).catch(() => {});
    }
  });
  viewport.addEventListener("mousedown", () => {
    if (!modalOpen) dragging = true;
  });
  window.addEventListener("mouseup", () => { dragging = false; });
  window.addEventListener("blur", () => {
    keys.clear();
    dragging = false;
  });
  window.addEventListener("mousemove", (e) => {
    if (warping || modalOpen) return;
    if (document.pointerLockElement === viewport || dragging) {
      const sensitivity = 0.22;
      camYaw += e.movementX * sensitivity;
      camPitch = Math.max(-35, Math.min(35, camPitch - e.movementY * sensitivity));
      applyCamera();
    }
  });

  // WASD / 矢印キー
  window.addEventListener("keydown", (e) => {
    if (modalOpen) return;
    const k = e.key.toLowerCase();
    if (["w", "a", "s", "d", "arrowup", "arrowdown", "arrowleft", "arrowright"].includes(k)) {
      keys.add(k);
    }
  });
  window.addEventListener("keyup", (e) => {
    keys.delete(e.key.toLowerCase());
  });

  let lastFrameTime = performance.now();
  function loop(now) {
    const dt = Math.min(0.05, Math.max(0.001, (now - lastFrameTime) / 1000));
    lastFrameTime = now;

    if (!warping && !modalOpen && keys.size > 0) {
      let f = 0;
      let s = 0;
      if (keys.has("w") || keys.has("arrowup")) f += 1;
      if (keys.has("s") || keys.has("arrowdown")) f -= 1;
      if (keys.has("a") || keys.has("arrowleft")) s -= 1;
      if (keys.has("d") || keys.has("arrowright")) s += 1;
      applyDeltaMove(f, s, dt);
    }
    requestAnimationFrame(loop);
  }

  // 画面ボタン
  document.querySelectorAll("[data-move]").forEach((el) => {
    let timer = null;
    const dir = el.dataset.move;
    const stop = () => {
      if (timer) { clearInterval(timer); timer = null; }
    };
    const start = () => {
      stop();
      moveStep(dir);
      timer = setInterval(() => moveStep(dir), 40);
    };
    el.addEventListener("mousedown", start);
    el.addEventListener("touchstart", (e) => { e.preventDefault(); start(); });
    el.addEventListener("touchcancel", stop);
    window.addEventListener("mouseup", stop);
    window.addEventListener("touchend", stop);
    window.addEventListener("blur", stop);
  });

  if (form) {
    form.addEventListener("submit", (e) => {
      e.preventDefault();
      warpToNextSpace();
    });
  }
  if (toggleBtn && hudPanel) {
    toggleBtn.addEventListener("click", () => {
      const collapsed = hudPanel.classList.toggle("collapsed");
      toggleBtn.textContent = collapsed ? "表示" : "隠す";
    });
  }

  resetToStart();
  requestAnimationFrame(loop);

  // たまに逆行する時計（リミナルスペースの時間感覚の崩壊演出）
  const clockEl = document.getElementById("vhs-clock");
  let clockMs = Date.now();
  let reverseLeft = 0;
  function pad2(n) {
    return String(n).padStart(2, "0");
  }
  setInterval(() => {
    if (!clockEl) return;
    if (reverseLeft > 0) {
      clockMs -= 1000;
      reverseLeft--;
      clockEl.classList.add("reversing");
    } else {
      clockMs += 1000;
      clockEl.classList.remove("reversing");
      // 約 12% の確率で 2〜5 秒だけ時間が逆行する
      if (Math.random() < 0.12) {
        reverseLeft = 2 + Math.floor(Math.random() * 4);
      }
    }
    const d = new Date(clockMs);
    // たまに年代が一瞬だけ 1998/1999 年に飛ぶ
    const year = Math.random() < 0.05 ? 1998 + Math.floor(Math.random() * 2) : d.getFullYear();
    const prefix = reverseLeft > 0 ? "◀ " : "";
    clockEl.textContent = `${prefix}${year}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`;
  }, 1000);

  // 時々（8〜16秒ごとに）文字化けテキスト API を呼んで画面に一瞬表示
  const glitchToast = document.getElementById("glitch-toast");
  function scheduleGlitchMessage() {
    const delay = 8000 + Math.random() * 8000;
    setTimeout(async () => {
      if (!warping && glitchToast) {
        try {
          const res = await fetch("api_glitch.php?t=" + Date.now());
          const data = await res.json();
          if (data && data.ok && data.corrupted) {
            glitchToast.textContent = data.corrupted;
            glitchToast.classList.add("show");
            setTimeout(() => glitchToast.classList.remove("show"), 3600);
          }
        } catch (e) {
          // 無視して次回へ
        }
      }
      scheduleGlitchMessage();
    }, delay);
  }
  scheduleGlitchMessage();
})();
