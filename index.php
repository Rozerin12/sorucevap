<?php
session_start();

if (!isset($_SESSION['sorucevap_items'])) {
    $_SESSION['sorucevap_items'] = [
        1 => [
            'id' => 1,
            'category' => 'Genel',
            'author' => 'anonim',
            'title' => 'İlk buluşmada en rahat ortam neresi olur?',
            'votes' => 4,
        ],
        2 => [
            'id' => 2,
            'category' => 'Web',
            'author' => 'dev_notu',
            'title' => 'Tek dosyada HTML, CSS, JS ve PHP ile temiz yapı nasıl kurulur?',
            'votes' => 7,
        ],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Geçersiz istek verisi.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action = (string)($data['action'] ?? '');

    if ($action === 'add') {
        $title = trim((string)($data['title'] ?? ''));
        $category = trim((string)($data['category'] ?? 'Genel'));
        $allowed = ['Genel', 'Web', 'Tasarım', 'Kod'];

        if (mb_strlen($title) < 6 || mb_strlen($title) > 140) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Soru 6 ile 140 karakter arasında olmalı.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!in_array($category, $allowed, true)) {
            $category = 'Genel';
        }

        $nextId = empty($_SESSION['sorucevap_items']) ? 1 : (max(array_keys($_SESSION['sorucevap_items'])) + 1);
        $item = [
            'id' => $nextId,
            'category' => $category,
            'author' => 'ziyaretci',
            'title' => $title,
            'votes' => 0,
        ];
        $_SESSION['sorucevap_items'][$nextId] = $item;

        echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'vote') {
        $id = (int)($data['id'] ?? 0);
        if (!isset($_SESSION['sorucevap_items'][$id])) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Soru bulunamadı.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $_SESSION['sorucevap_items'][$id]['votes']++;
        echo json_encode(['ok' => true, 'votes' => $_SESSION['sorucevap_items'][$id]['votes']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Bilinmeyen işlem.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$items = array_reverse($_SESSION['sorucevap_items'], true);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SoruCevap — Tek Dosya (HTML + CSS + JS + PHP)</title>
  <style>
    :root {
      --bg: #07080c;
      --card: #12141d;
      --card-2: #191c28;
      --line: #282d3f;
      --text: #f3f4f8;
      --muted: #98a0b8;
      --accent: #7c4dff;
      --accent-2: #ff6a2b;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
    }

    .wrap {
      max-width: 820px;
      margin: 0 auto;
      padding: 32px 16px 72px;
    }

    .head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 24px;
    }

    .head h1 {
      margin: 0;
      font-size: 1.8rem;
    }

    .head p {
      margin: 4px 0 0;
      color: var(--muted);
      font-size: 0.95rem;
    }

    .card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 14px;
      padding: 16px 18px;
      margin-bottom: 14px;
    }

    .composer {
      display: grid;
      grid-template-columns: 1fr auto auto;
      gap: 10px;
      margin-bottom: 14px;
    }

    input, select, button {
      font: inherit;
      border-radius: 10px;
      border: 1px solid var(--line);
      padding: 10px 13px;
    }

    input, select {
      background: var(--bg);
      color: var(--text);
    }

    button {
      cursor: pointer;
      color: var(--text);
      background: var(--card-2);
      transition: 0.15s ease;
    }

    button:hover {
      border-color: var(--accent);
    }

    .btn-primary {
      background: var(--accent);
      border-color: var(--accent);
      font-weight: 700;
    }

    .toolbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 16px;
    }

    .filters {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .chip.active {
      background: var(--accent-2);
      border-color: var(--accent-2);
      font-weight: 700;
    }

    .meta {
      display: flex;
      gap: 10px;
      align-items: center;
      font-size: 0.84rem;
      color: var(--muted);
      margin-bottom: 8px;
    }

    .tag {
      background: rgba(124, 77, 255, 0.16);
      color: #c3aeff;
      padding: 2px 10px;
      border-radius: 999px;
      font-weight: 600;
    }

    .q-title {
      margin: 0 0 12px;
      font-size: 1.12rem;
    }

    .status {
      min-height: 22px;
      font-size: 0.88rem;
      color: #8be9a8;
    }

    @media (max-width: 640px) {
      .composer { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <header class="head">
      <div>
        <h1>SoruCevap</h1>
        <p>Tek dosyada HTML, CSS, JavaScript ve PHP topluluk modülü</p>
      </div>
      <div class="status" id="statusMsg"></div>
    </header>

    <form id="askForm" class="card composer">
      <input type="text" id="titleInput" placeholder="Yeni bir soru yaz (en az 6 karakter)..." minlength="6" maxlength="140" required>
      <select id="catInput">
        <option value="Genel">Genel</option>
        <option value="Web">Web</option>
        <option value="Tasarım">Tasarım</option>
        <option value="Kod">Kod</option>
      </select>
      <button type="submit" class="btn-primary">Sor</button>
    </form>

    <div class="toolbar">
      <div class="filters" id="filterBar">
        <button type="button" class="chip active" data-cat="Tümü">Tümü</button>
        <button type="button" class="chip" data-cat="Genel">Genel</button>
        <button type="button" class="chip" data-cat="Web">Web</button>
        <button type="button" class="chip" data-cat="Tasarım">Tasarım</button>
        <button type="button" class="chip" data-cat="Kod">Kod</button>
      </div>
      <input type="search" id="searchInput" placeholder="Sorularda ara..." style="max-width: 220px;">
    </div>

    <div id="list">
      <?php foreach ($items as $item): ?>
        <article class="card q-card" data-id="<?= (int)$item['id'] ?>" data-cat="<?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?>">
          <div class="meta">
            <span class="tag"><?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>@<?= htmlspecialchars($item['author'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <h2 class="q-title"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <button type="button" class="vote-btn" data-id="<?= (int)$item['id'] ?>">
            👍 Beğen (<span class="vote-count"><?= (int)$item['votes'] ?></span>)
          </button>
        </article>
      <?php endforeach; ?>
    </div>
  </div>

  <script>
    const askForm = document.getElementById('askForm');
    const titleInput = document.getElementById('titleInput');
    const catInput = document.getElementById('catInput');
    const listEl = document.getElementById('list');
    const filterBar = document.getElementById('filterBar');
    const searchInput = document.getElementById('searchInput');
    const statusMsg = document.getElementById('statusMsg');

    let activeCat = 'Tümü';

    function setStatus(text) {
      statusMsg.textContent = text;
      clearTimeout(setStatus._t);
      setStatus._t = setTimeout(() => { statusMsg.textContent = ''; }, 2500);
    }

    function applyFilters() {
      const q = searchInput.value.trim().toLowerCase();
      listEl.querySelectorAll('.q-card').forEach((card) => {
        const cat = card.dataset.cat || '';
        const text = card.querySelector('.q-title').textContent.toLowerCase();
        const catMatch = activeCat === 'Tümü' || cat === activeCat;
        const textMatch = !q || text.includes(q);
        card.style.display = (catMatch && textMatch) ? '' : 'none';
      });
    }

    function createCardElement(item) {
      const art = document.createElement('article');
      art.className = 'card q-card';
      art.dataset.id = item.id;
      art.dataset.cat = item.category;

      const meta = document.createElement('div');
      meta.className = 'meta';

      const tag = document.createElement('span');
      tag.className = 'tag';
      tag.textContent = item.category;

      const author = document.createElement('span');
      author.textContent = '@' + item.author;

      meta.append(tag, author);

      const h2 = document.createElement('h2');
      h2.className = 'q-title';
      h2.textContent = item.title;

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'vote-btn';
      btn.dataset.id = item.id;
      btn.innerHTML = '👍 Beğen (<span class="vote-count">' + Number(item.votes || 0) + '</span>)';

      art.append(meta, h2, btn);
      return art;
    }

    askForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const title = titleInput.value.trim();
      const category = catInput.value;

      const res = await fetch(location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', title, category })
      });
      const data = await res.json();
      if (!data.ok) {
        setStatus(data.error || 'Eklenemedi.');
        return;
      }

      listEl.prepend(createCardElement(data.item));
      titleInput.value = '';
      applyFilters();
      setStatus('Soru eklendi.');
    });

    listEl.addEventListener('click', async (e) => {
      const btn = e.target.closest('.vote-btn');
      if (!btn) return;
      const id = Number(btn.dataset.id);

      const res = await fetch(location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'vote', id })
      });
      const data = await res.json();
      if (data.ok) {
        btn.querySelector('.vote-count').textContent = data.votes;
        setStatus('Beğeni güncellendi.');
      }
    });

    filterBar.addEventListener('click', (e) => {
      const chip = e.target.closest('.chip');
      if (!chip) return;
      activeCat = chip.dataset.cat;
      filterBar.querySelectorAll('.chip').forEach((c) => c.classList.toggle('active', c === chip));
      applyFilters();
    });

    searchInput.addEventListener('input', applyFilters);
  </script>
</body>
</html>
