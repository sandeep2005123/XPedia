const loaderEl = document.getElementById("js-preloader");
function toggleSidebar() {
    const sidebar = document.getElementById("genreSidebar");
    if (sidebar.style.width === "250px") {
        sidebar.style.width = "0";
    } else {
        sidebar.style.width = "250px";
        fetchGenres();
    }
}

function fetchGenres() {
    const genreList = document.getElementById("genreList");

    // Avoid reloading if already loaded
    if (genreList.children.length > 0) return;

        fetch("http://localhost:8080/mini-project/rawg_proxy.php?proxy_path=genres")
        .then(response => response.json())
        .then(data => {
            genreList.innerHTML = ""; // Clear first
            data.results.forEach(genre => {
                const li = document.createElement("li");
                li.innerHTML = `<a href="explore.php?genre=${genre.slug}">${genre.name}</a>`;
                genreList.appendChild(li);
            });
        })
        .catch(error => {
            genreList.innerHTML = "<li>Failed to load genres.</li>";
            console.error("Error loading genres:", error);
        });
}
