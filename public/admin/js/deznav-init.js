(function($) {
	
	function getUrlParams(dParam) {
		var dPageURL = window.location.search.substring(1),
			dURLVariables = dPageURL.split('&'),
			dParameterName,
			i;

		for (i = 0; i < dURLVariables.length; i++) {
			dParameterName = dURLVariables[i].split('=');

			if (dParameterName[0] === dParam) {
				return dParameterName[1] === undefined ? true : decodeURIComponent(dParameterName[1]);
			}
		}
	}
	
	var direction =  getUrlParams('dir');
	if(direction != 'rtl')
	{direction = 'ltr'; }

	var dezSettingsOptions = {
		typography: "poppins",
		version: "light",
		layout: "Vertical",
		headerBg: "color_1",
		navheaderBg: "color_1",
		sidebarBg: "color_1",
		sidebarStyle: "full",
		sidebarPosition: "fixed",
		headerPosition: "fixed",
		containerLayout: "full",
		direction: direction
	};
		
	// Template makes 768-1299px an icon-only "mini" sidebar (awkward on tablets).
	// Ours: below 1200px = overlay menu (hamburger), 1200px+ = full sidebar.
	function adminSidebar(){
		new dezSettings(dezSettingsOptions);
		jQuery('body').attr('data-sidebar-style', jQuery(window).innerWidth() < 1200 ? 'overlay' : 'full');
	}
	adminSidebar();

	jQuery(window).on('resize', adminSidebar);

})(jQuery);