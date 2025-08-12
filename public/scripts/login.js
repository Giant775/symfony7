const signin_overlay = document.getElementById("signin-overlay");
const signin_input = document.getElementById("registration_form_user_email");
const signin_submit = document.getElementById("signin-btn");

function hideSigninModal() {  
  signin_overlay.style.display = "none";
}

function showSigninModal() {
  signin_overlay.style.display = "flex";
  signin_input.focus();
}

function signinSubmit(e) {
  e.preventDefault();
  (async () => {
    const form = signin_submit.closest("form");
    const formData = new FormData(form);

    try {
      const response = await fetch(form.action, {
        method: "POST",
        body: formData,
        headers: {
          "X-Requested-With": "XMLHttpRequest"
        }
      });

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const result = await response.json();

      hideSigninModal(); // Your function to close the modal

      if (result.success) {
        alert("The verification link was sent to your email. Please check your inbox.");
      } else {
        if (Array.isArray(result.errors)) {
          for (const error of result.errors) {
            if (error instanceof Error) {
              console.error("Error:", error.message);
            } else {
              console.error("Error:", error);
            }
          }
        } else if (result.errors instanceof Error) {
          // If it's a single error, log it directly
          console.error("Error:", result.errors.message);
        } else {
          console.error("Error:", result.errors);
        }
        alert(result.errors);
      }
    } catch (errors) {
      console.error("Errors:", errors);      
      // alert("An error occurred during registration.");
    }
  })();
}

signin_submit.addEventListener("click", signinSubmit);
signin_input.addEventListener("keydown", e => {
  if (e.key === "Enter") signinSubmit(e);
});

window.addEventListener("DOMContentLoaded", () => {
  hideSigninModal();
});
