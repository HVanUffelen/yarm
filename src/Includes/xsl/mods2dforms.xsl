<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:param name="otp" select="otp"/>
	<xsl:param name="usr" select="usr"/>

	<xsl:variable name="output" select="$otp"/>
	<xsl:variable name="user" select="$usr"/>

	<xsl:include href="mods2dforms_Var_Inc.xsl"/>

	<xsl:include href="mods2dforms_Templ_MMods_Inc.xsl"/>

	<xsl:include href="mods2dforms_Templ_ToRes_Inc.xsl"/>

	<xsl:include href="mods2dforms_Templates.xsl"/>

</xsl:stylesheet>
