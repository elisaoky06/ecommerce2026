// This function runs when the "Register" button on view/register.php is
// clicked (see the button's onclick="registerCustomer()" attribute).
// It validates the form in the browser, then sends the data to the
// server-side action file, which does the actual database insert.
function registerCustomer() {
	// Read and trim() each field's value so accidental leading/trailing
	// spaces don't count as valid input.
	var name = document.getElementById("customer_name").value.trim();
	var email = document.getElementById("customer_email").value.trim();
	var pass = document.getElementById("customer_pass").value.trim();
	var confirmPass = document.getElementById("confirm_pass").value.trim();
	var country = document.getElementById("customer_country").value.trim();
	var city = document.getElementById("customer_city").value.trim();
	var contact = document.getElementById("customer_contact").value.trim();

	// The <p id="formMessage"> element where feedback is shown to the user
	var messageEl = document.getElementById("formMessage");

	// A simple regular expression to check for a basic "something@something.something" shape
	var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	var passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;

	// Client-side validation: stop here if any required field is empty.
	// This is just for a fast, friendly response in the browser - the
	// server (actions/customer_register_action.php) validates again too,
	// since client-side checks can always be bypassed.
	if (!name || !email || !pass || !confirmPass || !country || !city || !contact) {
		messageEl.textContent = "Please fill in all required fields.";
		return;
	}

	// Stop here if the email doesn't look valid
	if (!emailPattern.test(email)) {
		messageEl.textContent = "Please enter a valid email address.";
		return;
	}

	if (!passwordPattern.test(pass)) {
	messageEl.textContent = "Password must be 8+ characters with uppercase, lowercase, a number and a special character (@$!%*?&).";
	return;
}

	// Both password boxes must match
	if (pass !== confirmPass) {
		messageEl.textContent = "Passwords do not match.";
		return;
	}

	// FormData automatically collects every input's name="" and value
	// from the form, so we don't have to build the request body by hand.
	var formData = new FormData(document.getElementById("registerForm"));

	// Send the form data to the action file using a POST request.
	// fetch() returns a Promise, so .then() runs once each step finishes.
	fetch("../actions/register_action.php", {
		method: "POST",
		body: formData
	})
		.then(function (response) {
			// Parse the JSON response the action file sent back
			return response.json();
		})
		.then(function (data) {
			// Show whatever message the server sent (success or failure)
			messageEl.textContent = data.message;

			// If it worked, clear the form and send the user to the login page
			if (data.success) {
				document.getElementById("registerForm").reset();
				setTimeout(function () {
					window.location.href = "login.php";
				}, 1200);
			}
		})
		.catch(function () {
			// Runs if the request itself failed (e.g. network/server error)
			messageEl.textContent = "Something went wrong. Please try again.";
		});
}

// This function runs when the "Login" button on view/login.php is
// clicked (see the button's onclick="loginCustomer()" attribute).
// It validates the form in the browser, then sends the data to the
// server-side action file, which checks it against the database.
function loginCustomer() {
	var email = document.getElementById("customer_email").value.trim();
	var pass = document.getElementById("customer_pass").value.trim();

	var messageEl = document.getElementById("formMessage");

	var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

	// Client-side validation: stop here if any required field is empty.
	// The server (actions/customer_login_action.php) validates again too,
	// since client-side checks can always be bypassed.
	if (!email || !pass) {
		messageEl.textContent = "Please enter your email and password.";
		return;
	}

	// Stop here if the email doesn't look valid
	if (!emailPattern.test(email)) {
		messageEl.textContent = "Please enter a valid email address.";
		return;
	}

	// FormData automatically collects every input's name="" and value
	// from the form, so we don't have to build the request body by hand.
	var formData = new FormData(document.getElementById("loginForm"));

	// Send the form data to the action file using a POST request.
	fetch("../actions/login_action.php", {
		method: "POST",
		body: formData
	})
		.then(function (response) {
			return response.json();
		})
		.then(function (data) {
			messageEl.textContent = data.message;

			// If login worked, the server has already set the session -
			// send the browser to the homepage (or account page).
			if (data.success) {
				// Go back to the page that asked for login (e.g. checkout.php), otherwise home.
				var next = new URLSearchParams(window.location.search).get("next");
				window.location.href = (next && /^[a-z_]+\.php$/.test(next)) ? next : "../index.php";
			}
		})

				.catch(function () {
			messageEl.textContent = "Something went wrong. Please try again.";
		});
}

// Shows/hides every password box on the page (Password and Confirm Password
// on register.php, just Password on login.php). Ticked = visible.
function togglePassword(checkbox) {
	var show = checkbox ? checkbox.checked : document.getElementById("customer_pass").type === "password";
	["customer_pass", "confirm_pass"].forEach(function (id) {
		var field = document.getElementById(id);
		if (field) field.type = show ? "text" : "password";
	});
}




// To keep building this app, add one function here for each form/action
// pair you create (e.g. a future updateCustomer() or deleteCustomer()).
