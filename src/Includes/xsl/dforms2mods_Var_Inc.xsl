<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<!--    <xsl:variable name="del">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="', '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="'; '"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="end">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="'&quot;,&quot;'"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="stp">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="'&quot;'"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="emp">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="'-&quot;,&quot;'"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="spc">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="' '"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="' '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="' '"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>

-->
	<xsl:variable name="ty">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'TY'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'PT'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_0'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'BTex_Type'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'type'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'TY  - '"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="aut">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'AU'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'AU'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_A'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'author'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'author'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="trl">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'TR'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_QU'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'translator'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'translator'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="edt">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'A2'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'BE'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_E'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'editor'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'editor'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="ctb">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'contributor'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'contributor'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="pro">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'PR'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=producer: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'producer'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="act">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'}annote=actor: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'actor'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="aus">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=textwriter: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'textwriter'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="cmp">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'CO'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=composer: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'composer'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="chr">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'CH'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'choreographer'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'choreographer'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="dir">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'DI'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=director: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'director'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="ill">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'IL'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_Y'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=Illustrator: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'illustrator'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="art">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=artist: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'artist'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="a2">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=further author: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'editor'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<!--    <xsl:variable name="a21">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'AU'"/> <!-\- Hm, 2x AU mogelijk, anders A21? -\->
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'Skip '"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'annote=further author: '"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;a21  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="a22">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'A22'"/> <!-\- Hm, wordt $A22 wel gebruikt? -\->
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'Skip '"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'annote=further author: '"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;A22  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
-->
	<xsl:variable name="ab">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'AB'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'AB'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_X'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'abstract'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'abstract'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="av">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'AV'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote=location: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'source_library'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="av2">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'AV2'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'location'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c1">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C1'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_M'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'signature'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c2">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C2'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'copyright'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'file_license'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c3">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C3'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_AN'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'year_original_title'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="cy1">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'CY1'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'place_original_title'"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>

	<xsl:variable name="c41">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C41'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'CT'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'corporate'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'Skip'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c42">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C42'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'CT'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'conference'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c5">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'C5'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'publisher_original_title'"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>

	<!--<xsl:variable name="c51" select="'&#xa;C51  - '"></xsl:variable>-->

	<xsl:variable name="c6">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'SP'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'BP'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_P'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'pages'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'pages'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c7">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C7'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'series_editor'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="c8">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C8'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'SE'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_B'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'series'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'series_title'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--    <xsl:variable name="c9">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'C9'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'Skip Abbreviated series title: '"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;C9  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="c0">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C0'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_V'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'volume'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'series_volume'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="cy">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'CY'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'PI'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_C'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'address'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'place'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!-- <xsl:variable name="cz">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'&#xa;CZ  - '"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="''"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;CZ  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>  = $c2 -->
	<xsl:variable name="et">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'ET'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_7'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'edition'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'edition'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<!--<xsl:variable name="et2">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'ET2'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_7'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'edition original'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;ET2  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
    </xsl:choose>
    </xsl:variable>-->

	<xsl:variable name="id">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'SN'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'SN'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_AT'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'identifier'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'identifier_value'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="doi">
		<xsl:choose>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'doi'"/>
			</xsl:when>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'DO'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'Skip'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="doiLong">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'DOI'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="'Skip'"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--    <xsl:variable name="id2">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'ID2'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'SN'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_AT'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'identifier'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;ID2  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="is">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'IS'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'IS'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_N'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'issue'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'issue'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="jo">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'JO'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'SO'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_J'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'booktitle'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'container'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--<xsl:variable name="ja">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'JA'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'SO'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_J'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;JA  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="kw">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'KW'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'ID'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_K'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'keywords'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'keywords'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--   <xsl:variable name="kw2">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'KW'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'ID'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_K'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'keywords'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;KW  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="m3">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'M3'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'DT'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_9'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'genre'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--   <xsl:variable name="m31">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'M31'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'DT'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_9'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'keywords'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;M31  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="m32">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'M32'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'DT'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_9'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'keywords'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;M32  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="n1">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'N1'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_Z'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'notes'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--  <xsl:variable name="n2">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'N2'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_Z'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'annote'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;N2  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="la">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'LA'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'LA'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_G'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'language'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'language_target'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="la2">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'LA2'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_GT'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'languageoriginal'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'language_source'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="op">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'OP'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annotate=Original title: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'orig_title'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="py">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'PY'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'PY'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_D'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'year'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'year'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<!--   <xsl:variable name="py1">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'PY1'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'PY'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_D'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'year'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;PY1  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="pb">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'PB'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'PU'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_I'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'publisher'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'publisher'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<!--<xsl:variable name="sn">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'SN'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'SN'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_AT'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'identifier'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;SN  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
    <xsl:variable name="sn1">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'SN1'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'SN'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_AT'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'identifier'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;SN1  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="ti">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'TI'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'TI'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_T'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'title'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'title'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="t2">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'T2'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--   <xsl:variable name="t3">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'ti3  - '"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'EN_S'"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'title'"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;ti3  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>-->
	<xsl:variable name="u2">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'U2'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_DC'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'annote= physical description: '"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'physical_description'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<!--    <xsl:variable name="u21">
        <xsl:choose>
            <xsl:when test="$input = 'RIS'">
                <xsl:value-of select="'U21'"/>
            </xsl:when>
            <xsl:when test="$input = 'ISI'">
                <xsl:value-of select="'Skip'"/>
            </xsl:when>
            <xsl:when test="$input = 'Endnote'">
                <xsl:value-of select="'Skip Physical description: '"/>
            </xsl:when>
            <xsl:when test="$input = 'BibTeX'">
                <xsl:value-of select="'annote= physical description: '"/>
            </xsl:when>
            <xsl:when test="$input = 'YARM'">
                <xsl:value-of select="'&#xa;U21  - '"/>
            </xsl:when>
            <xsl:otherwise>
                <xsl:value-of select="''"/>
            </xsl:otherwise>
        </xsl:choose>
    </xsl:variable>
-->
	<xsl:variable name="ur">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'UR'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'UT'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_U'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'url'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'url'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="vl">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'VL'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'VL'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'EN_V'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'volume'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'volume'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>


	<!--New variables!-->

	<xsl:variable name="aui">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'preface_postface'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="c4">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'C4'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'issue_title'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="Copu">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'comments_on_publication'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="Copr_po">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'comments_on_preface_postface'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="Coil">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'comments_on_illustrations'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="Cotr">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'comments_on_translation'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="Id">
		<xsl:choose>
			<xsl:when test="$input = 'RIS'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'ISI'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'Endnote'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'BibTeX'">
				<xsl:value-of select="'Skip'"/>
			</xsl:when>
			<xsl:when test="$input = 'YARM'">
				<xsl:value-of select="'Id'"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="''"/>
			</xsl:otherwise>
		</xsl:choose>
	</xsl:variable>

	<xsl:variable name="startCollection" select="'&lt;modsCollection xmlns=&quot;http://www.loc.gov/mods/v3&quot;&gt;&#xA;'"/>
	<xsl:variable name="endCollection" select="'&lt;/modsCollection&gt;&#xa;'"/>
	<xsl:variable name="startMods">
		<xsl:choose>
			<xsl:when test="$input = 'YARM'"><xsl:text>&lt;mods version="3.8"&gt;&#xa;</xsl:text></xsl:when>
			<xsl:otherwise><xsl:text>&lt;mods version="3.2"&gt;&#xa;</xsl:text></xsl:otherwise>
		</xsl:choose>
	</xsl:variable>
	<xsl:variable name="endMods" select="'&lt;/mods&gt;&#xa;'"/>


</xsl:stylesheet>
