// Switch Login / Register Forms
function showForm(formId) {
    document.querySelectorAll(".form-box").forEach(form => form.classList.remove("active"));
    document.getElementById(formId).classList.add("active");
    //basically select all form and deactivate it, then active when it's selected.
}

function validatePasswords() {
    var pwd = document.getElementById("password").value;
    var retypePwd = document.getElementById("confirmPassword").value;
    
    if (pwd.length < 9) {
        clearPasswordFields();
        return false;
    }

    var hasUppercase = /[A-Z]/.test(pwd);
    if (!hasUppercase) {
        clearPasswordFields();
        return false;
    }

    var hasSymbol = /[^A-Za-z0-9]/.test(pwd);
    if (!hasSymbol) {
        clearPasswordFields();
        return false;
    }

    if (pwd.value !== retypePwd.value) {
        clearPasswordFields();
        return false;
    } 
    return true;
}

function clearPasswordFields() {
    document.getElementById("password").value = "";
    document.getElementById("confirmPassword").value = "";
    document.getElementById("password").focus();
}

