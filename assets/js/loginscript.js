window.xintraLoginFlow = Boolean(document.getElementById("login-app"));
var emailLabel = document.querySelector('#loginEmailLabel'), email = document.querySelector('#loginEmail'), passwordLabel = document.querySelector('#loginPasswordLabel'), password = document.querySelector('#loginPassword'), showPasswordCheck = document.querySelector('#showPasswordCheck'), showPasswordToggle = document.querySelector('#showPasswordToggle'), mySVG = document.querySelector('.svgContainer'), twoFingers = document.querySelector('.twoFingers'), armL = document.querySelector('.armL'), armR = document.querySelector('.armR'), eyeL = document.querySelector('.eyeL'), eyeR = document.querySelector('.eyeR'), nose = document.querySelector('.nose'), mouth = document.querySelector('.mouth'), mouthBG = document.querySelector('.mouthBG'), mouthSmallBG = document.querySelector('.mouthSmallBG'), mouthMediumBG = document.querySelector('.mouthMediumBG'), mouthLargeBG = document.querySelector('.mouthLargeBG'), mouthMaskPath = document.querySelector('#mouthMaskPath'), mouthOutline = document.querySelector('.mouthOutline'), tooth = document.querySelector('.tooth'), tongue = document.querySelector('.tongue'), chin = document.querySelector('.chin'), face = document.querySelector('.face'), eyebrow = document.querySelector('.eyebrow'), outerEarL = document.querySelector('.earL .outerEar'), outerEarR = document.querySelector('.earR .outerEar'), earHairL = document.querySelector('.earL .earHair'), earHairR = document.querySelector('.earR .earHair'), hair = document.querySelector('.hair'), bodyBG = document.querySelector('.bodyBGnormal'), bodyBGchanged = document.querySelector('.bodyBGchanged');
var activeElement, curEmailIndex, screenCenter, svgCoords, emailCoords, emailScrollMax, chinMin = .5, dFromC, mouthStatus = "small", blinking, eyeScale = 1, eyesCovered = false, showPasswordClicked = false;
var eyeLCoords, eyeRCoords, noseCoords, mouthCoords, eyeLAngle, eyeLX, eyeLY, eyeRAngle, eyeRX, eyeRY, noseAngle, noseX, noseY, mouthAngle, mouthX, mouthY, mouthR, chinX, chinY, chinS, faceX, faceY, faceSkew, eyebrowSkew, outerEarX, outerEarY, hairX, hairS;

function calculateFaceMove(e) {
	if (window.xintraLoginFlow) {
		if (window.xintraTrackYetiCaret) window.xintraTrackYetiCaret();
		return;
	}
	var 	
		carPos = email.selectionEnd,
		div = document.createElement('div'),
		span = document.createElement('span'),
		copyStyle = getComputedStyle(email),
		caretCoords = {}
	;
	if(carPos == null || carPos == 0) {
		// if browser doesn't support 'selectionEnd' property on input[type="email"], use 'value.length' property instead
		carPos = email.value.length;
	}
	[].forEach.call(copyStyle, function(prop){
		div.style[prop] = copyStyle[prop];
	});
	div.style.position = 'absolute';
	document.body.appendChild(div);
	div.textContent = email.value.substr(0, carPos);
	span.textContent = email.value.substr(carPos) || '.';
	div.appendChild(span);
	
	if(email.scrollWidth <= emailScrollMax) {
		caretCoords = getPosition(span);
		dFromC = screenCenter - (caretCoords.x + emailCoords.x);
		eyeLAngle = getAngle(eyeLCoords.x, eyeLCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
		eyeRAngle = getAngle(eyeRCoords.x, eyeRCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
		noseAngle = getAngle(noseCoords.x, noseCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
		mouthAngle = getAngle(mouthCoords.x, mouthCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
	} else {
		eyeLAngle = getAngle(eyeLCoords.x, eyeLCoords.y, emailCoords.x + emailScrollMax, emailCoords.y + 25);
		eyeRAngle = getAngle(eyeRCoords.x, eyeRCoords.y, emailCoords.x + emailScrollMax, emailCoords.y + 25);
		noseAngle = getAngle(noseCoords.x, noseCoords.y, emailCoords.x + emailScrollMax, emailCoords.y + 25);
		mouthAngle = getAngle(mouthCoords.x, mouthCoords.y, emailCoords.x + emailScrollMax, emailCoords.y + 25);
	}
	
	eyeLX = Math.cos(eyeLAngle) * 20;
	eyeLY = Math.sin(eyeLAngle) * 10;
	eyeRX = Math.cos(eyeRAngle) * 20;
	eyeRY = Math.sin(eyeRAngle) * 10;
	noseX = Math.cos(noseAngle) * 23;
	noseY = Math.sin(noseAngle) * 10;
	mouthX = Math.cos(mouthAngle) * 23;
	mouthY = Math.sin(mouthAngle) * 10;
	mouthR = Math.cos(mouthAngle) * 6;
	chinX = mouthX * .8;
	chinY = mouthY * .5;
	chinS = 1 - ((dFromC * .15) / 100);
	if(chinS > 1) {
		chinS = 1 - (chinS - 1);
		if(chinS < chinMin) {
			chinS = chinMin;	
		}
	}
	faceX = mouthX * .3;
	faceY = mouthY * .4;
	faceSkew = Math.cos(mouthAngle) * 5;
	eyebrowSkew = Math.cos(mouthAngle) * 25;
	outerEarX = Math.cos(mouthAngle) * 4;
	outerEarY = Math.cos(mouthAngle) * 5;
	hairX = Math.cos(mouthAngle) * 6;
	hairS = 1.2;	
	
	TweenMax.to(eyeL, 1, {x: -eyeLX , y: -eyeLY, ease: Expo.easeOut});
	TweenMax.to(eyeR, 1, {x: -eyeRX , y: -eyeRY, ease: Expo.easeOut});
	TweenMax.to(nose, 1, {x: -noseX, y: -noseY, rotation: mouthR, transformOrigin: "center center", ease: Expo.easeOut});
	TweenMax.to(mouth, 1, {x: -mouthX , y: -mouthY, rotation: mouthR, transformOrigin: "center center", ease: Expo.easeOut});
	TweenMax.to(chin, 1, {x: -chinX, y: -chinY, scaleY: chinS, ease: Expo.easeOut});
	TweenMax.to(face, 1, {x: -faceX, y: -faceY, skewX: -faceSkew, transformOrigin: "center top", ease: Expo.easeOut});
	TweenMax.to(eyebrow, 1, {x: -faceX, y: -faceY, skewX: -eyebrowSkew, transformOrigin: "center top", ease: Expo.easeOut});
	TweenMax.to(outerEarL, 1, {x: outerEarX, y: -outerEarY, ease: Expo.easeOut});
	TweenMax.to(outerEarR, 1, {x: outerEarX, y: outerEarY, ease: Expo.easeOut});
	TweenMax.to(earHairL, 1, {x: -outerEarX, y: -outerEarY, ease: Expo.easeOut});
	TweenMax.to(earHairR, 1, {x: -outerEarX, y: outerEarY, ease: Expo.easeOut});
	TweenMax.to(hair, 1, {x: hairX, scaleY: hairS, transformOrigin: "center bottom", ease: Expo.easeOut});	
		
	document.body.removeChild(div);
};

function onEmailInput(e) {
	calculateFaceMove(e);
	var value = email.value;
	curEmailIndex = value.length;
	
	// very crude email validation to trigger effects
	if(curEmailIndex > 0) {
		if(mouthStatus == "small") {
			mouthStatus = "medium";
			TweenMax.to([mouthBG, mouthOutline, mouthMaskPath], 1, {morphSVG: mouthMediumBG, shapeIndex: 8, ease: Expo.easeOut});
			TweenMax.to(tooth, 1, {x: 0, y: 0, ease: Expo.easeOut});
			TweenMax.to(tongue, 1, {x: 0, y: 1, ease: Expo.easeOut});
			if (!window.xintraLoginFlow) TweenMax.to([eyeL, eyeR], 1, {scaleX: .85, scaleY: .85, ease: Expo.easeOut});
			eyeScale = .85;
		}
		if(value.includes("@")) {
			mouthStatus = "large";
			TweenMax.to([mouthBG, mouthOutline, mouthMaskPath], 1, {morphSVG: mouthLargeBG, ease: Expo.easeOut});
			TweenMax.to(tooth, 1, {x: 3, y: -2, ease: Expo.easeOut});
			TweenMax.to(tongue, 1, {y: 2, ease: Expo.easeOut});
			if (!window.xintraLoginFlow) TweenMax.to([eyeL, eyeR], 1, {scaleX: .65, scaleY: .65, ease: Expo.easeOut, transformOrigin: "center center"});
			eyeScale = .65;
		} else {
			mouthStatus = "medium";
			TweenMax.to([mouthBG, mouthOutline, mouthMaskPath], 1, {morphSVG: mouthMediumBG, ease: Expo.easeOut});
			TweenMax.to(tooth, 1, {x: 0, y: 0, ease: Expo.easeOut});
			TweenMax.to(tongue, 1, {x: 0, y: 1, ease: Expo.easeOut});
			if (!window.xintraLoginFlow) TweenMax.to([eyeL, eyeR], 1, {scaleX: .85, scaleY: .85, ease: Expo.easeOut});
			eyeScale = .85;
		}
	} else {
		mouthStatus = "small";
		TweenMax.to([mouthBG, mouthOutline, mouthMaskPath], 1, {morphSVG: mouthSmallBG, shapeIndex: 9, ease: Expo.easeOut});
		TweenMax.to(tooth, 1, {x: 0, y: 0, ease: Expo.easeOut});
		TweenMax.to(tongue, 1, {y: 0, ease: Expo.easeOut});
		if (!window.xintraLoginFlow) TweenMax.to([eyeL, eyeR], 1, {scaleX: 1, scaleY: 1, ease: Expo.easeOut});
		eyeScale = 1;
	}
}

function onEmailFocus(e) {
	activeElement = "email";
	e.target.parentElement.classList.add("focusWithText");
	//stopBlinking();
	//calculateFaceMove();
	onEmailInput();
}

function onEmailBlur(e) {
	activeElement = null;
	setTimeout(function() {
		if(activeElement == "email") {
		} else {
			if(e.target.value == "") {
				e.target.parentElement.classList.remove("focusWithText");
			}
			//startBlinking();
			resetFace();
		}
	}, 100);
}

function onEmailLabelClick(e) {
	activeElement = "email";
}

function onPasswordFocus(e) {
	activeElement = "password";
	if(!eyesCovered) {
		coverEyes();
	}
}

function onPasswordBlur(e) {
	activeElement = null;
	setTimeout(function() {
		if(activeElement == "toggle" || activeElement == "password") {
		} else {
			uncoverEyes();
		}
	}, 100);
}

function onPasswordToggleFocus(e) {
	activeElement = "toggle";
	if(!eyesCovered) {
		coverEyes();
	}
}

function onPasswordToggleBlur(e) {
	activeElement = null;
	if(!showPasswordClicked) {
		setTimeout(function() {
			if(activeElement == "password" || activeElement == "toggle") {
			} else {
				uncoverEyes();
			}
		}, 100);
	}
}

function onPasswordToggleMouseDown(e) {
	showPasswordClicked = true;
}

function onPasswordToggleMouseUp(e) {
	showPasswordClicked = false;
}

function onPasswordToggleChange(e) {
	setTimeout(function() {
		// if checkbox is checked, show password
		if(e.target.checked) {
			password.type = "text";
			spreadFingers();

		// if checkbox is off, hide password
		} else {
			password.type = "password";
			closeFingers();
		}	
	}, 100);
}

function onPasswordToggleClick(e) {
	//console.log("click: " + e.target.id);
	e.target.focus();
}

function spreadFingers() {
	var scale = window.xintraLoginFlow && mySVG ? mySVG.getBoundingClientRect().width / 200 : 1;
	TweenMax.to(twoFingers, .35, {transformOrigin: "bottom left", rotation: 30, x: -9 * scale, y: -2 * scale, ease: Power2.easeInOut});
}

function closeFingers() {
	TweenMax.to(twoFingers, .35, {transformOrigin: "bottom left", rotation: 0, x: 0, y: 0, ease: Power2.easeInOut});
}

function coverEyes() {
	if (window.xintraLoginFlow && window.xintraCoverYetiEyes) {
		window.xintraCoverYetiEyes();
		eyesCovered = true;
		return;
	}
	var scale = window.xintraLoginFlow && mySVG ? mySVG.getBoundingClientRect().width / 200 : 1;
	TweenMax.killTweensOf([armL, armR]);
	TweenMax.set([armL, armR], {visibility: "visible"});
	TweenMax.to(armL, .45, {x: -93 * scale, y: 10 * scale, rotation: 0, ease: Quad.easeOut});
	TweenMax.to(armR, .45, {x: -93 * scale, y: 10 * scale, rotation: 0, ease: Quad.easeOut, delay: .1});
	TweenMax.to(bodyBG, .45, {morphSVG: bodyBGchanged, ease: Quad.easeOut});
	eyesCovered = true;
}

function uncoverEyes() {
	if (window.xintraLoginFlow && window.xintraUncoverYetiEyes) {
		window.xintraUncoverYetiEyes();
		eyesCovered = false;
		return;
	}
	var scale = window.xintraLoginFlow && mySVG ? mySVG.getBoundingClientRect().width / 200 : 1;
	TweenMax.killTweensOf([armL, armR]);
	TweenMax.to(armL, 1.35, {y: 220 * scale, ease: Quad.easeOut});
	TweenMax.to(armL, 1.35, {rotation: 105, transformOrigin: "top left", ease: Quad.easeOut, delay: .1});
	TweenMax.to(armR, 1.35, {y: 220 * scale, ease: Quad.easeOut});
	TweenMax.to(armR, 1.35, {rotation: -105, transformOrigin: "top right", ease: Quad.easeOut, delay: .1, onComplete: function() {
		TweenMax.set([armL, armR], {visibility: "hidden"});
	}});
	TweenMax.to(bodyBG, .45, {morphSVG: bodyBG, ease: Quad.easeOut});
	eyesCovered = false;
}

function resetFace() {
	TweenMax.to([eyeL, eyeR], 1, {x: 0, y: 0, ease: Expo.easeOut});
	TweenMax.to(nose, 1, {x: 0, y: 0, scaleX: 1, scaleY: 1, ease: Expo.easeOut});
	TweenMax.to(mouth, 1, {x: 0, y: 0, rotation: 0, ease: Expo.easeOut});
	TweenMax.to(chin, 1, {x: 0, y: 0, scaleY: 1, ease: Expo.easeOut});
	TweenMax.to([face, eyebrow], 1, {x: 0, y: 0, skewX: 0, ease: Expo.easeOut});
	TweenMax.to([outerEarL, outerEarR, earHairL, earHairR, hair], 1, {x: 0, y: 0, scaleY: 1, ease: Expo.easeOut});
}

function startBlinking(delay) {
	if(delay) {
		delay = getRandomInt(delay);
	} else {
		delay = 1;
	}
	blinking = TweenMax.to([eyeL, eyeR], .1, {delay: delay, scaleY: 0, yoyo: true, repeat: 1, transformOrigin: "center center", onComplete: function() {
		startBlinking(12);
	}});
}

function stopBlinking() {
	blinking.kill();
	blinking = null;
	TweenMax.set([eyeL, eyeR], {scaleY: eyeScale});
}

function getRandomInt(max) {
	return Math.floor(Math.random() * Math.floor(max));
}

function getAngle(x1, y1, x2, y2) {
	var angle = Math.atan2(y1 - y2, x1 - x2);
	return angle;
}

function getPosition(el) {
	var xPos = 0;
	var yPos = 0;

	while (el) {
		if (el.tagName == "BODY") {
			// deal with browser quirks with body/window/document and page scroll
			var xScroll = el.scrollLeft || document.documentElement.scrollLeft;
			var yScroll = el.scrollTop || document.documentElement.scrollTop;

			xPos += (el.offsetLeft - xScroll + el.clientLeft);
			yPos += (el.offsetTop - yScroll + el.clientTop);
		} else {
			// for all other non-BODY elements
			xPos += (el.offsetLeft - el.scrollLeft + el.clientLeft);
			yPos += (el.offsetTop - el.scrollTop + el.clientTop);
		}

		el = el.offsetParent;
	}
	//console.log("xPos: " + xPos + ", yPos: " + yPos);
	return {
		x: xPos,
		y: yPos
	};
}

function isMobileDevice() {
	var check = false;
	(function(a){if(/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino|android|ipad|playbook|silk/i.test(a)||/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i.test(a.substr(0,4))) check = true;})(navigator.userAgent||navigator.vendor||window.opera);
	return check;
};

// Funciones para manejar intentos fallidos y bloqueos
function getFailedAttempts() {
	const data = localStorage.getItem('loginAttempts');
	if (!data) return { count: 0, timestamp: null };
	const parsed = JSON.parse(data);
	// Si han pasado 5 minutos, resetear
	if (Date.now() - parsed.timestamp > 5 * 60 * 1000) {
		localStorage.removeItem('loginAttempts');
		return { count: 0, timestamp: null };
	}
	return parsed;
}

function recordFailedAttempt() {
	const data = getFailedAttempts();
	data.count++;
	data.timestamp = Date.now();
	localStorage.setItem('loginAttempts', JSON.stringify(data));
}

function isLoginBlocked() {
	const data = getFailedAttempts();
	return data.count >= 3;
}

function getBlockedTimeRemaining() {
	const data = getFailedAttempts();
	if (data.count < 3) return 0;
	const elapsed = Date.now() - data.timestamp;
	const remaining = (5 * 60 * 1000) - elapsed;
	return remaining > 0 ? Math.ceil(remaining / 1000) : 0;
}

function showBlockedLogin(btn) {
	btn.disabled = true;
	btn.classList.add("opacity-50", "cursor-not-allowed");
	alertify.error("❌ Demasiados intentos. Intenta en 5 minutos.");
	
	const updateTimer = () => {
		const remaining = getBlockedTimeRemaining();
		if (remaining > 0) {
			const minutes = Math.floor(remaining / 60);
			const seconds = remaining % 60;
			btn.textContent = `Bloqueado ${minutes}:${String(seconds).padStart(2, '0')}`;
			setTimeout(updateTimer, 1000);
		} else {
			btn.disabled = false;
			btn.classList.remove("opacity-50", "cursor-not-allowed");
			btn.textContent = "Ingresar";
			localStorage.removeItem('loginAttempts');
		}
	};
	
	updateTimer();
}

function showSuccessTimer(btn) {
	let countdown = 3;
	btn.disabled = true;
	btn.classList.add("opacity-50", "cursor-not-allowed");
	btn.textContent = `Redirigiendo en ${countdown}s...`;
	
	const timer = setInterval(() => {
		countdown--;
		if (countdown > 0) {
			btn.textContent = `Redirigiendo en ${countdown}s...`;
		} else {
			clearInterval(timer);
			window.location.href = "home.php";
		}
	}, 1000);
}

function initLoginForm() {
	svgCoords = getPosition(mySVG);
	emailCoords = getPosition(email);
	screenCenter = svgCoords.x + (mySVG.offsetWidth / 2);
	eyeLCoords = {x: svgCoords.x + 84, y: svgCoords.y + 76};
	eyeRCoords = {x: svgCoords.x + 113, y: svgCoords.y + 76};
	noseCoords = {x: svgCoords.x + 97, y: svgCoords.y + 81};
	mouthCoords = {x: svgCoords.x + 100, y: svgCoords.y + 100};
	
	// handle events for email input
	email.addEventListener('focus', onEmailFocus);
	email.addEventListener('blur', onEmailBlur);
	email.addEventListener('input', onEmailInput);
	email.addEventListener('input', () => email.classList.remove('input-error'));
	emailLabel.addEventListener('click', onEmailLabelClick);
	
	// handle events for password input
	password.addEventListener('focus', onPasswordFocus);
	password.addEventListener('blur', onPasswordBlur);
	password.addEventListener('input', () => password.classList.remove('input-error'));
	//passwordLabel.addEventListener('click', onPasswordLabelClick);
	
	// handle events for password checkbox
	showPasswordCheck.addEventListener('change', onPasswordToggleChange);
	showPasswordCheck.addEventListener('focus', onPasswordToggleFocus);
	showPasswordCheck.addEventListener('blur', onPasswordToggleBlur);
	showPasswordCheck.addEventListener('click', onPasswordToggleClick);
	showPasswordToggle.addEventListener('mouseup', onPasswordToggleMouseUp);
	showPasswordToggle.addEventListener('mousedown', onPasswordToggleMouseDown);
	
	// move arms to initial positions
	var yetiScale = window.xintraLoginFlow && mySVG ? mySVG.getBoundingClientRect().width / 200 : 1;
	TweenMax.set(armL, {x: -93 * yetiScale, y: 220 * yetiScale, rotation: 105, transformOrigin: "top left"});
	TweenMax.set(armR, {x: -93 * yetiScale, y: 220 * yetiScale, rotation: -105, transformOrigin: "top right"});
	
	// set initial mouth property (fixes positioning bug)
	TweenMax.set(mouth, {transformOrigin: "center center"});
	
	// activate blinking
	if (!window.xintraLoginFlow) startBlinking(5);
	
	emailScrollMax = email.scrollWidth;
	
	if(isMobileDevice() && !window.xintraLoginFlow) {
		password.type = "text";
		showPasswordCheck.checked = true;
		TweenMax.set(twoFingers, {transformOrigin: "bottom left", rotation: 30, x: -9, y: -2, ease: Power2.easeInOut});
	}
	
	console.clear();
	
	// Verificar si el login está bloqueado al cargar la página
	if (isLoginBlocked() && !window.xintraLoginFlow) {
		const btn = document.getElementById('login');
		showBlockedLogin(btn);
	}
}

initLoginForm();

document.getElementById('login').addEventListener('click', async (e) => {
  e.preventDefault();

  const btn = e.currentTarget;
  
  // Verificar si está bloqueado
  if (isLoginBlocked()) {
    showBlockedLogin(btn);
    return;
  }

  if (btn.disabled) return;
  btn.disabled = true;
  btn.classList.add("opacity-50", "cursor-not-allowed");
  btn.textContent = "Ingresando..."; 

  const usuario = document.getElementById('loginEmail').value.trim();
  const password = document.getElementById('loginPassword').value.trim();
  const turnstileToken = document.querySelector('[name="cf-turnstile-response"]')?.value || '';

  if (!usuario || !password) {
    document.getElementById('loginEmail').classList.remove('input-error');
    document.getElementById('loginPassword').classList.remove('input-error');
    
    if (!usuario) {
      document.getElementById('loginEmail').classList.add('input-error');
    }
    if (!password) {
      document.getElementById('loginPassword').classList.add('input-error');
    }
    
    btn.disabled = false;
    btn.classList.remove("opacity-50", "cursor-not-allowed");
    btn.textContent = "Ingresar";
    return;
  }

  if (document.querySelector('.cf-turnstile') && !turnstileToken) {
    alertify.error("❌ Completa la verificación de seguridad");
    btn.disabled = false;
    btn.classList.remove("opacity-50", "cursor-not-allowed");
    btn.textContent = "Ingresar";
    return;
  }

  const formData = new FormData();
  formData.append('usuario', usuario);
  formData.append('password', password);
  formData.append('cf-turnstile-response', turnstileToken);

  try {
    const res = await fetch('controller/acceso.php', {
      method: 'POST',
      body: formData
    });

    const data = await res.json();

    if (data.ok) {
      alertify.success("✅ Acceso correcto, redirigiendo...");
      localStorage.removeItem('loginAttempts'); // Limpiar intentos fallidos
      showSuccessTimer(btn);
    } else {
			const isInactiveUser = (data.message || "").toLowerCase().includes("desactivado por inactividad");
			if (!isInactiveUser) {
				recordFailedAttempt(); // Registrar intento fallido solo si no es baja por inactividad
			}
      
      // Verificar si debe bloquearse
      if (isLoginBlocked()) {
        showBlockedLogin(btn);
      } else {
        const remainingAttempts = 3 - getFailedAttempts().count;
        alertify.error(data.message || `❌ Usuario o contraseña incorrectos. Intentos restantes: ${remainingAttempts}`);
        if (window.turnstile) turnstile.reset();
        btn.disabled = false;
        btn.classList.remove("opacity-50", "cursor-not-allowed");
        btn.textContent = "Ingresar";
      }
    }
  } catch (error) {
    alertify.error("❌ Error al conectar con el servidor");
    console.error(error);
    if (window.turnstile) turnstile.reset();
    btn.disabled = false;
    btn.classList.remove("opacity-50", "cursor-not-allowed");
    btn.textContent = "Ingresar";
  }
});
