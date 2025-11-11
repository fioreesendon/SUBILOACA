/* =========  Referencias ========= */
const registerBtn   = document.getElementById("registerBtn");
const modalRegister = document.getElementById("modalRegister");
const closeRegister = document.getElementById("closeRegister");

const registerForm  = document.getElementById("registerForm");
const message       = document.getElementById("message");

const userProfile   = document.getElementById("userProfile");
const usernameDisp  = document.getElementById("usernameDisplay");
const rightSection  = document.getElementById("rightSection");

/* =========  Abrir / cerrar modal ========= */
registerBtn.addEventListener("click", () => {
  modalRegister.style.display = "block";
  message.textContent = "";
});

closeRegister.addEventListener("click", () => {
  modalRegister.style.display = "none";
});

/* =========  Envío del formulario ========= */
registerForm.addEventListener("submit", (e) => {
  e.preventDefault();

  const username = registerForm.username.value.trim();
  const password = registerForm.password.value;   
  if (!username) return;

  /*  Guardamos la “sesión” en localStorage  */
  localStorage.setItem("userSession", JSON.stringify({ username, password }));

  modalRegister.style.display = "none";
  showUserProfile();   // actualizamos la UI
});

/* =========  Mostrar / ocultar perfil según sesión ========= */
function showUserProfile() {
  const session = localStorage.getItem("userSession");

  if (session) {
    const { username } = JSON.parse(session);

    // Topbar
    usernameDisp.textContent = username;
    userProfile.style.display = "flex";
    registerBtn.style.display = "none";

    // Sidebar
    sidebarUserSection.innerHTML = `
      <div class="sidebar-profile">
        <img src="user.png" alt="Perfil">
        <span style="color:white;"><strong>${username}</strong></span>
      </div>
    `;

  } else {
    // Topbar
    userProfile.style.display = "none";
    registerBtn.style.display = "inline-block";

    // Sidebar
    sidebarUserSection.innerHTML = `
      <button class="sidebar-register" onclick="openRegisterModal()">Regístrese</button>
    `;
  }
}



/*  Cerrar modal haciendo clic fuera  */
window.addEventListener("click", (e) => {
  if (e.target === modalRegister) {
    modalRegister.style.display = "none";
  }
});

function openRegisterModal() {
  modalRegister.style.display = "block";
  message.textContent = "";
}

showUserProfile(); 
