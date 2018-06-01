function tryFunc(fName,args){    
	if(typeof window[fName]==='function'){
		window[fName](args);
	}else{
		if(args){
			if(args.href){  
				window.open(args.href)}
			}    
	}
	return false;
}


jQuery(document).ready(function($){
	$(".expand-content").hide();
	$(".expand").addClass("collapsed");
	$(".expand .expand-click").click(function () {
		$(this).parents(".expand").toggleClass("collapsed");
		$(this).parents(".expand").toggleClass("expanded");
		$(this).parents(".expand-item").toggleClass("hover");
		$(this).children('.icon-17').toggleClass("icon-expand");
		$(this).children('.icon-17').toggleClass("icon-collapse");
		$(this).parents('.expand').children('.expand-content').slideToggle("fast");
	});

	$(".juice-cs-close-btn").click(function(){ hideJuiceBanner(); });

	if(getCookie("jCookie")!="accettati"){ $("#juice-cs-banner").show(); }
	
});


jQuery( window ).scroll(function($) {
	if(jQuery(".juice_container").length <= 0) hideJuiceBanner();
});

function hideJuiceBanner(){
	if(jQuery("#juice-cs-banner").is(":visible")) {
		jQuery("#juice-cs-banner").hide();
		setCookie("jCookie", "accettati", 31);
	}
}

function getCookie(cname) {
    var name = cname + "=";
    var ca = document.cookie.split(';');
    for(var i=0; i<ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0)==' ') c = c.substring(1);
        if (c.indexOf(name) == 0) return c.substring(name.length, c.length);
    }
    return "";
}

function setCookie(cname, cvalue, exdays) {
    var d = new Date();
    d.setTime(d.getTime() + (exdays*24*60*60*1000));
    var expires = "expires="+d.toUTCString();
    document.cookie = cname + "=" + cvalue + "; " + expires + "; path=/";
}