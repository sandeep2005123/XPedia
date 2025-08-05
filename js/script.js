const gameList = document.querySelector(".main-game-list");
const loaderEl = document.getElementById("js-preloader");
const loadMoreGamesBtn = document.querySelector(".main-button");
let nextGameListUrl = null;

// ✅ Simple in-memory cache
const cache = {};

// Initial API call through proxy
const baseUrl = `rawg_proxy.php?dates=2020-01-01,2025-12-31&ordering=-added&page_size=10`;

// Load games with cache
function loadGames(proxyUrl) {
    loaderEl.classList.remove("loaded");

    // ✅ If already cached, render from memory
    if (cache[proxyUrl]) {
        console.log("Loaded from cache:", proxyUrl);
        renderGames(cache[proxyUrl]);
        return;
    }

    fetch(proxyUrl)
        .then(response => response.json())
        .then(data => {
            cache[proxyUrl] = data; // ✅ Store in cache
            renderGames(data);
        })
        .catch(error => {
            console.error("An error occurred:", error);
            gameList.insertAdjacentHTML("beforeend", "<p>Error loading games. Please try again.</p>");
            loaderEl.classList.add("loaded");
        });
}

// Render games (and trailer buttons)
function renderGames(data) {
    const games = data.results;
    nextGameListUrl = data.next && data.next.includes('?')
        ? `rawg_proxy.php?${new URL(data.next).searchParams.toString()}`
        : null;

    if (!games || games.length === 0) {
        gameList.insertAdjacentHTML("beforeend", "<p>No games found.</p>");
        loaderEl.classList.add("loaded");
        return;
    }

    const fetchPromises = games.map(game => {
        const wishlistBtn = `
            <a href="add_to_wishlist.php?game_id=${encodeURIComponent(game.id)}&game_slug=${encodeURIComponent(game.slug)}&game_name=${encodeURIComponent(game.name)}&game_image=${encodeURIComponent(game.background_image || '')}&redirect=${encodeURIComponent(window.location.href)}" 
               class="details-button wishlist-button" 
               style="margin-left:10px;">
                Add to Wishlist
            </a>
        `;

        const trailerProxyUrl = `rawg_proxy.php?proxy_path=games/${game.id}/movies`;

        // ✅ Check trailer cache
        if (cache[trailerProxyUrl]) {
            return Promise.resolve(renderGameCard(game, cache[trailerProxyUrl], wishlistBtn));
        }

        // ❌ Not cached, fetch and cache
        return fetch(trailerProxyUrl)
            .then(response => response.json())
            .then(videoData => {
                cache[trailerProxyUrl] = videoData;
                return renderGameCard(game, videoData, wishlistBtn);
            });
    });

    Promise.all(fetchPromises).then(() => {
        loaderEl.classList.add("loaded");
        if (loadMoreGamesBtn) {
            loadMoreGamesBtn.classList.toggle("hidden", !nextGameListUrl);
        }
    });
}

// Render one game card
function renderGameCard(game, videoData, wishlistBtn) {
    const trailer = videoData.results?.[0];
    const trailerUrl = trailer?.data?.max || trailer?.data?.['480'] || null;

    const trailerBtn = trailerUrl
        ? `<button class="details-button trailer-button" data-trailer="${trailerUrl}" style="margin-left: 10px;">Watch Trailer</button>`
        : '';

    const gameItemEl = `
        <div class="col-lg-3 col-md-6 col-sm-10 mb-4">
            <div class="game-card">
                <img src="${game.background_image || 'default.jpg'}" class="card-img-top rounded-3" alt="${game.name}">
                <div class="card-body">
                    <h5 class="card-title mb-2">${game.name}</h5>
                    <p class="text-muted">Released: ${game.released || 'Unknown'}</p>
                    <a href="details.php?id=${game.id}" class="details-button">View Details</a>
                    ${wishlistBtn}
                    ${trailerBtn}
                </div>
            </div>
        </div>
    `;

    if (gameList) {
        gameList.insertAdjacentHTML("beforeend", gameItemEl);
    }
}

// Load more button click
if (loadMoreGamesBtn) {
    loadMoreGamesBtn.addEventListener("click", () => {
        if (nextGameListUrl) {
            loadGames(nextGameListUrl);
        }
    });
}

// Trailer modal logic
document.addEventListener("click", function (e) {
    if (e.target.classList.contains("trailer-button")) {
        document.querySelectorAll(".trailer-modal").forEach(modal => modal.remove());

        const videoUrl = e.target.getAttribute("data-trailer");
        const videoModal = document.createElement("div");
        videoModal.className = "trailer-modal";
        videoModal.innerHTML = `
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <video controls autoplay>
                    <source src="${videoUrl}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        `;
        document.body.appendChild(videoModal);
    } else if (e.target.classList.contains("close-modal")) {
        e.target.closest(".trailer-modal").remove();
    }
});

// Wishlist button logic (future AJAX handling can go here)
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('wishlist-button')) {
        // e.preventDefault(); // Uncomment if using AJAX wishlist
        // Optional: Implement AJAX wishlist logic
    }
});

// Initial load
loadGames(baseUrl);
