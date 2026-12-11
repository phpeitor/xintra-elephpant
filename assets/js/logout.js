(function () {
  "use strict";

  const logoutBtn = document.getElementById("logout-btn");
  if (!logoutBtn) return;

  logoutBtn.addEventListener("click", function (event) {
    event.preventDefault();

    const logout = () => {
      window.location.href = "controller/logout.php";
    };

    if (window.alertify && typeof window.alertify.confirm === "function") {
      window.alertify.confirm(
        "Cerrar sesión",
        "¿Seguro que deseas salir?",
        logout,
        function () {
          window.alertify.message("Cancelado");
        }
      );
      return;
    }

    if (window.confirm("¿Seguro que deseas cerrar sesión?")) logout();
  });
})();
