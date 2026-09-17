<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:variable name="cvsheader"
		select="'&quot;Mods Version&quot;,&quot;ID&quot;,&quot;Type&quot;,&quot;Author&quot;,&quot;Translator&quot;,&quot;Editor&quot;,&quot;Producer&quot;,&quot;Actor&quot;,&quot;Textwriter&quot;,&quot;Composer&quot;,&quot;Choreographer&quot;,&quot;Director&quot;,&quot;Illustrator&quot;,&quot;Artist&quot;,&quot;Preface/Postface&quot;,&quot;Title&quot;,&quot;OI_Publisher&quot;,&quot;OI_Place&quot;,&quot;OI_Edition&quot;,&quot;OI_Year&quot;,&quot;Language&quot;,&quot;Abstract&quot;,&quot;Keyword(s)&quot;,&quot;Note(s)&quot;,&quot;Location&quot;,&quot;Source Library&quot;,&quot;Signature&quot;,&quot;Url&quot;,&quot;Access condition&quot;,&quot;Genre&quot;,&quot;Identifier(s)&quot;,&quot;phys. description&quot;,&quot;Title original&quot;,&quot;Year original&quot;,&quot;Languagae original&quot;,&quot;RI_Corporate&quot;,&quot;RI_Conference&quot;,&quot;RItS_Series title&quot;,&quot;RItS_Series title abbrev.&quot;,&quot;RItH_corporate&quot;,&quot;RItH_conference&quot;,&quot;RItH_Container&quot;,&quot;RItH_Year&quot;,&quot;RItH_Publisher&quot;,&quot;RItH_Place&quot;,&quot;RItH_Edition&quot;,&quot;RItH_Volume&quot;,&quot;RItH_Number&quot;,&quot;RItH_Page(s)&quot;,&quot;End&quot;'"/>

	<xsl:variable name="del">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="', '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'; '"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="end">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'},&#xa;'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="';#;'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'&quot;,&quot;'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="stp">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'&quot;'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="emp">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'-&quot;,&quot;'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="spc">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="' '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="''"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="' '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="' '"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="ty">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'TY  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'PT '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'%0 '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'@'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;TYPE => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'TY  - '"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="aut">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;AU  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;author => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="ctb">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;AU  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;contributor => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	
	<xsl:variable name="oth">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;AU  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;contributor => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="trl">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;TR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%? '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'translator={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;translator => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="edt">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A2  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;BE '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%E '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'editor={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;editor => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="pro">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;PR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;producer => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="act">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A4_AC  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;actor => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="aus">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A4_TE  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;textwriter => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="cmp">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;CO  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;composer => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="chr">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;CH  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;choreographer => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="dir">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;DI  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;director => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="ill">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;IL  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Y '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;illustrator => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="art">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A4_AR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;artist => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="aui">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A4_PR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;preface_postface => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	
	<xsl:variable name="wst">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;AU  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;preface_postface => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	
	<xsl:variable name="wpr">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A4_PR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;preface_postface => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="win">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A4_PR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%A '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;preface_postface => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	
	<xsl:variable name="a2">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;A2  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;BE '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%E '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'author={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;A2  - '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="ab">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;AB  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;AB '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%X '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'abstract={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;abstract => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="av">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;AV  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'annote={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;source_library => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="av2">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'AV'"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'annote={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;location => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c1">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C1  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;signature => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c2">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C2  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'copyright={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;lizenz => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c3">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C3  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%&amp; '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;year_original_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>


	<xsl:variable name="c4">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C4  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;issue_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c41">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C41  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;CT '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;corporate => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'Skip'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c42">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C42  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;CT '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;conference => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c5">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C5  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;publisher_original_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c6">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;SP  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;BP '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%P '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'pages={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;pages => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c7">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C7  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%E '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'series editor={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;series_editor => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c8">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C8  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;SE '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%B '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'series={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;series_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c9">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C9  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%B '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;abbrev_series_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c0">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;C0  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%6 '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'volume={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;series_volume => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="cy">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;CY  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;PI '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%C '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'address={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;place => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="cy1">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;CY1  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select= "'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select= "'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;place_original_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="et">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;ET  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%7 '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'edition={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;edition => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="id">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;SN  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;SN '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%@ '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'identifier={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;identifier => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>



	<xsl:variable name="is">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;IS  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;IS '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%N '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'number={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;issue => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="jo">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;JO  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;SO '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%J '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'booktitle={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;container => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--<xsl:variable name="ja">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;JA  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;SO '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%J '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;JA  - '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>-->

	<xsl:variable name="kw">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;KW  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;ID '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%K '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'keywords={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;keywords => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="m3">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;M3  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;DT '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%9 '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'keywords={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;genre => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="n1">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;N1  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'annote={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;notes => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="la">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;LA  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;LA '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%G '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'language={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;languageTarget => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="la2">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;LA2  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%G '"/>
				<!--????-->
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'languageOriginal={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;languageOriginal => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="op">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;OP  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Q '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'annote={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;orig_title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="py">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;Y1  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;PY '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%D '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'year={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;year => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="pb">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;PB  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;PU '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%I '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'publisher={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;publisher => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="ti">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;TI  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;TI '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%T '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'title={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;title => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	
	<xsl:variable name="sti">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;subtitle => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="u2">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;U2  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%Z '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'annote={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;physical_description => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="ur">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;UR  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;UT '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%U '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'url={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;url => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	
	<xsl:variable name="vl">
		<xsl:choose>
			<xsl:when test="$output = 'RIS'">
				<xsl:value-of select="'&#xa;VL  - '"/>
			</xsl:when>
			<xsl:when test="$output = 'ISI'">
				<xsl:value-of select="'&#xa;VL '"/>
			</xsl:when>
			<xsl:when test="$output = 'ENW'">
				<xsl:value-of select="'&#xa;%V '"/>
			</xsl:when>
			<xsl:when test="$output = 'BTX'">
				<xsl:value-of select="'volume={'"/>
			</xsl:when>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="'&#xa;volume => '"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

</xsl:stylesheet>
