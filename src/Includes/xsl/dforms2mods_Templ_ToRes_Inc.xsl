<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:template name="showNodeTY">
		<xsl:param name="ty"/>
		<xsl:param name="input"/>

		<xsl:variable name="wTy" select="./*[name() = $ty]/text()"/>

		<xsl:if test="$input = 'YARM'">
			<xsl:variable name="gTy">
				<xsl:choose>
					<xsl:when test="$wTy = 'Audio Book'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Composition'">
						<xsl:value-of select="'composition'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Musical'">
						<xsl:value-of select="'musical composition'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Opera'">
						<xsl:value-of select="'opera'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Radio'">
						<xsl:value-of select="'sound recording'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Movie'">
						<xsl:value-of select="'motion picture'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Television'">
						<xsl:value-of select="'filmstrip'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Dance'">
						<xsl:value-of select="'dance'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Book Whole'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Book Chapter'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Journal Article'">
						<xsl:value-of select="'article'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Magazine Article'">
						<xsl:value-of select="'magazine article'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Newspaper Article'">
						<xsl:value-of select="'newspaper'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Comic'">
						<xsl:value-of select="'comic'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:value-of select="'manuscript'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Theater'">
						<xsl:value-of select="'theater'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Artwork'">
						<xsl:value-of select="'art original'"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:text>&lt;genre type=&quot;YARM&quot;&gt;</xsl:text>
			<xsl:value-of select="$gTy"/>
			<xsl:text>&lt;/genre&gt;&#xa;</xsl:text>

		</xsl:if>

		<xsl:if test="$input = 'RIS'">
			<xsl:variable name="gTy">
				<xsl:choose>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MPCT'">
						<xsl:value-of select="'motion picture'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'ADVS'">
						<xsl:value-of select="'filmstrip'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'ART'">
						<xsl:value-of select="'dance'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'BOOK'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'CHAP'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'JOUR'">
						<xsl:value-of select="'article'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MGZN'">
						<xsl:value-of select="'magazine article'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'NEWS'">
						<xsl:value-of select="'newspaper'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'COMIC'">
						<xsl:value-of select="'BOOK'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MANSCPT'">
						<xsl:value-of select="'manuscript'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'ART'">
						<xsl:value-of select="'theater'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Artwork'">
						<xsl:value-of select="'art original'"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:text>&lt;genre type=&quot;YARM&quot;&gt;</xsl:text>
			<xsl:value-of select="$gTy"/>
			<xsl:text>&lt;/genre&gt;&#xa;</xsl:text>
		</xsl:if>


		<xsl:if test="$input = 'BibTeX'">
			<xsl:variable name="gTy">
				<xsl:choose>
					<!--					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'MPCT'">
						<xsl:value-of select="'motion picture'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'ADVS'">
						<xsl:value-of select="'filmstrip'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'ART'">
						<xsl:value-of select="'dance'"/>
					</xsl:when>-->
					<xsl:when test="$wTy = 'Booklet'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Book'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Inbook'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Incollection'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Inproceedings'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Conference'">
						<xsl:value-of select="'article'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Article'">
						<xsl:value-of select="'article'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Manual'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Masterthesis'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Phdthesis'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Proceedings'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Techreport'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Unpublished'">
						<xsl:value-of select="'manuscript'"/>
					</xsl:when>
					<!--<xsl:when test="$wTy = 'ART'">
						<xsl:value-of select="'theater'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Artwork'">
						<xsl:value-of select="'art original'"/>
					</xsl:when>-->
					<xsl:otherwise>
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:text>&lt;genre type=&quot;YARM&quot;&gt;</xsl:text>
			<xsl:value-of select="$gTy"/>
			<xsl:text>&lt;/genre&gt;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="$input = 'Endnote'">
			<xsl:variable name="gTy">
				<xsl:choose>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:when>
					<!--<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>-->
					<!--</xsl:when>-->
					<xsl:when test="$wTy = 'Film or Broadcast'">
						<xsl:value-of select="'motion picture'"/>
					</xsl:when>
					<!--				<xsl:when test="$wTy = 'Film or Broadcast'">
						<xsl:value-of select="'filmstrip'"/>
					</xsl:when>-->
					<!--		<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'dance'"/>-->
					<!--</xsl:when>-->
					<xsl:when test="$wTy = 'Book'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Book Section'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Journal Article'">
						<xsl:value-of select="'article'"/>
					</xsl:when>
					<!--	<xsl:when test="$wTy = 'Journal article'">
						<xsl:value-of select="'article'"/>
					</xsl:when>-->
					<!--	<xsl:when test="$wTy = 'Book'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>-->
					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:value-of select="'manuscript'"/>
					</xsl:when>
					<!--<xsl:when test="$wTy = 'ART'">
						<xsl:value-of select="'theater'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Artwork'">
						<xsl:value-of select="'art original'"/>
					</xsl:when>-->
					<!--<xsl:otherwise>
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:otherwise>-->
					<xsl:otherwise>
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:text>&lt;genre type=&quot;YARM&quot;&gt;</xsl:text>
			<xsl:value-of select="$gTy"/>
			<xsl:text>&lt;/genre&gt;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="$input = 'ISI'">
			<xsl:variable name="gTy">
				<xsl:choose>
					<!--					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'miscellaneous'"/>
					</xsl:when>-->
					<!--<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'sound'"/>-->
					<!--</xsl:when>-->
					<!--					<xsl:when test="$wTy = 'Film or Broadcast'">
						<xsl:value-of select="'motion picture'"/>
					</xsl:when>-->
					<!--				<xsl:when test="$wTy = 'Film or Broadcast'">
						<xsl:value-of select="'filmstrip'"/>
					</xsl:when>-->
					<!--		<xsl:when test="$wTy = 'Generic'">
						<xsl:value-of select="'dance'"/>-->
					<!--</xsl:when>-->
					<xsl:when test="$wTy = 'B'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>
					<!--					<xsl:when test="$wTy = 'Book Section'">
						<xsl:value-of select="'book chapter'"/>
					</xsl:when>
-->
					<xsl:when test="$wTy = 'J'">
						<xsl:value-of select="'article'"/>
					</xsl:when>
					<!--	<xsl:when test="$wTy = 'Journal article'">
						<xsl:value-of select="'article'"/>
					</xsl:when>-->
					<!--	<xsl:when test="$wTy = 'Book'">
						<xsl:value-of select="'book whole'"/>
					</xsl:when>-->
					<!--					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:value-of select="'manuscript'"/>
					</xsl:when>
-->
					<!--<xsl:when test="$wTy = 'ART'">
						<xsl:value-of select="'theater'"/>
					</xsl:when>
					<xsl:when test="$wTy = 'Artwork'">
						<xsl:value-of select="'art original'"/>
					</xsl:when>-->
					<xsl:otherwise>
						<xsl:value-of select="'Unknown'"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:text>&lt;genre type=&quot;YARM&quot;&gt;</xsl:text>
			<xsl:value-of select="$gTy"/>
			<xsl:text>&lt;/genre&gt;&#xa;</xsl:text>
		</xsl:if>


		<xsl:choose>
			<xsl:when test="$input = 'YARM'">
				<xsl:text>&lt;typeOfResource&gt;</xsl:text>
				<xsl:choose>
					<xsl:when test="$wTy = 'Composition'">
						<xsl:text>notated music</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Audio Book' or $wTy = 'Radio' or $wTy = 'Opera' or $wTy = 'Musical'">
						<xsl:text>sound recording</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Comic' or $wTy = 'Graphic Novel'">
						<xsl:text>mixed material</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Movie' or $wTy = 'Television'">
						<xsl:text>moving image</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Map'">
						<xsl:text>cartographic</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Software'">
						<xsl:text>software, multimedia</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:text>manuscript</xsl:text>
					</xsl:when>
					<xsl:otherwise>
						<xsl:text>text</xsl:text>
					</xsl:otherwise>
				</xsl:choose>
				<xsl:text>&lt;/typeOfResource&gt;&#xa;</xsl:text>
			</xsl:when>

			<xsl:when test="$input = 'RIS'">
				<xsl:text>&lt;typeOfResource&gt;</xsl:text>
				<xsl:choose>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:text>sound recording</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Audio Book' or $wTy = 'Radio' or $wTy = 'Opera' or $wTy = 'Musical'">
						<xsl:text>sound recording</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Comic' or $wTy = 'Graphic Novel'">
						<xsl:text>mixed material</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'ADVS' or $wTy = 'MPCT'">
						<xsl:text>moving image</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Map'">
						<xsl:text>cartographic</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Software'">
						<xsl:text>software, multimedia</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:text>manuscript</xsl:text>
					</xsl:when>
					<xsl:otherwise>
						<xsl:text>text</xsl:text>
					</xsl:otherwise>
				</xsl:choose>
				<xsl:text>&lt;/typeOfResource&gt;&#xa;</xsl:text>
			</xsl:when>

			<xsl:when test="$input = 'Endnote'">
				<xsl:text>&lt;typeOfResource&gt;</xsl:text>
				<xsl:choose>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:text>generic</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Audio Book' or $wTy = 'Radio' or $wTy = 'Opera' or $wTy = 'Musical'">
						<xsl:text>generic</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Comic' or $wTy = 'Graphic Novel'">
						<xsl:text>generic</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'ADVS' or $wTy = 'MPCT'">
						<xsl:text>Film or Broadcast</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Map'">
						<xsl:text>generic</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Software'">
						<xsl:text>Computer Programm</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:text>generic</xsl:text>
					</xsl:when>
					<xsl:otherwise>
						<xsl:text>text</xsl:text>
					</xsl:otherwise>
				</xsl:choose>
				<xsl:text>&lt;/typeOfResource&gt;&#xa;</xsl:text>
			</xsl:when>


			<xsl:when test="$input = 'ISI' or $input = 'BibTeX'">
				<xsl:text>&lt;typeOfResource&gt;</xsl:text>
				<!--				<xsl:choose>
					<xsl:when test="$wTy = 'MUSIK'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Audio Book' or $wTy ='Radio'or $wTy ='Opera' or $wTy ='Musical'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Comic' or $wTy ='Graphic Novel'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'ADVS' or $wTy ='MPCT'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Map'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Software'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:when test="$wTy = 'Manuscript'">
						<xsl:text>Unknown</xsl:text>
					</xsl:when>
					<xsl:otherwise>-->
				<xsl:text>text</xsl:text>
				<!--					</xsl:otherwise>
				</xsl:choose>-->
				<xsl:text>&lt;/typeOfResource&gt;&#xa;</xsl:text>
			</xsl:when>

		</xsl:choose>


	</xsl:template>

</xsl:stylesheet>
