<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">

	<xsl:strip-space elements="*"/>
	<xsl:output method="text" indent="yes"/>

	<xsl:template match="node() | @*">
		<xsl:copy>
			<xsl:apply-templates select="node() | @*"/>
		</xsl:copy>
	</xsl:template>

	<xsl:template match="mods:name">
		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'author' or mods:role/mods:roleTerm[@type = 'code'] = 'aut'">
			<xsl:text disable-output-escaping="yes">author => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'editor' or mods:role/mods:roleTerm[@type = 'code'] = 'edt'">
			<xsl:text disable-output-escaping="yes">editor => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'translator' or mods:role/mods:roleTerm[@type = 'code'] = 'trl'">
			<xsl:text disable-output-escaping="yes">translator => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'producer' or mods:role/mods:roleTerm[@type = 'code'] = 'pro'">
			<xsl:text disable-output-escaping="yes">producer => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'actor' or mods:role/mods:roleTerm[@type = 'code'] = 'act'">
			<xsl:text disable-output-escaping="yes">actor => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'txtwriter' or mods:role/mods:roleTerm[@type = 'code'] = 'aus'">
			<xsl:text disable-output-escaping="yes">txtwriter => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'composer' or mods:role/mods:roleTerm[@type = 'code'] = 'com'">
			<xsl:text disable-output-escaping="yes">composer => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'choreographer' or mods:role/mods:roleTerm[@type = 'code'] = 'chr'">
			<xsl:text disable-output-escaping="yes">choreographer => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'director' or mods:role/mods:roleTerm[@type = 'code'] = 'dir'">
			<xsl:text disable-output-escaping="yes">director => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'illustrator' or mods:role/mods:roleTerm[@type = 'code'] = 'ill'">
			<xsl:text disable-output-escaping="yes">illustrator => </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="mods:role/mods:roleTerm[@type = 'text'] = 'artist' or mods:role/mods:roleTerm[@type = 'code'] = 'art'">
			<xsl:text disable-output-escaping="yes">keywords => </xsl:text>
			<xsl:text disable-output-escaping="yes">artist :  </xsl:text>
			<xsl:choose>
				<xsl:when test="mods:namePart[@type = 'family'] != ''">
					<xsl:choose>
						<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
							<xsl:text disable-output-escaping="yes"> </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
							<xsl:text disable-output-escaping="yes">, </xsl:text>
							<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:if>
	</xsl:template>

	<xsl:template match="mods:titleInfo">
		<xsl:text disable-output-escaping="yes">
title => </xsl:text>
		<xsl:value-of select="mods:title"/>
		<xsl:if test="mods:subTitle">
			<xsl:text disable-output-escaping="yes"> - </xsl:text>
			<xsl:value-of select="mods:subTitle"/>
		</xsl:if>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>
	<xsl:template match="mods:titleInfo[@type = 'alternative']" name="split">
		<xsl:param name="pText" select="."/>
		<xsl:if test="string-length($pText)">
			<xsl:text>comments_on_publication => </xsl:text>
			<xsl:value-of select="substring-after(substring-before($pText, ')'), '(')"/>
			<xsl:text>;;&#xa;</xsl:text>
			<xsl:text>comments_on_illustrations => </xsl:text>
			<xsl:value-of select="substring-before(substring-after($pText, '.'), '.')"/>
			<xsl:text>;;&#xa;</xsl:text>
			<xsl:text>comments_on_preface_postface => </xsl:text>
			<xsl:value-of select="substring-after(substring-after($pText, '.'), '.')"/>
			<xsl:text>;;&#xa;</xsl:text>

		</xsl:if>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template match="mods:originInfo">
		<xsl:text disable-output-escaping="yes">
year => </xsl:text>
		<xsl:choose>
			<xsl:when test="mods:dateCreated">
				<xsl:value-of select="mods:dateCreated"/>
			</xsl:when>
			<xsl:when test="mods:dateIssued">
				<xsl:choose>
					<xsl:when test="mods:dateIssued[@encoding = 'marc']">
						<xsl:value-of select="mods:dateIssued[@encoding]"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="mods:dateIssued"/>
					</xsl:otherwise>
				</xsl:choose>

			</xsl:when>
		</xsl:choose>
		<xsl:text>;;&#xa;</xsl:text>

		<xsl:choose>
			<xsl:when test="contains(mods:dateIssued, '[')">
				<xsl:text disable-output-escaping="yes">
comments_on_publication => </xsl:text>
				<xsl:value-of select="mods:dateIssued"/>
			</xsl:when>

		</xsl:choose>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
publisher => </xsl:text>
		<xsl:value-of select="mods:publisher"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
place => </xsl:text>
		<xsl:value-of select="mods:place/mods:placeTerm[@type = 'text']"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">edition => </xsl:text>
		<xsl:value-of select="mods:edition"/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>


	<xsl:template match="mods:language[@objectPart = 'translation']">

		<xsl:text disable-output-escaping="yes">
language => </xsl:text>

		<xsl:value-of select="mods:languageTerm"/>
		<xsl:text>;;&#xa;</xsl:text>

	</xsl:template>

	<xsl:template match="mods:language">

		<xsl:choose>
			<xsl:when test="mods:languageTerm[@authority]">
				<xsl:text disable-output-escaping="yes">
language_original => </xsl:text>

				<xsl:value-of select="mods:languageTerm"/>
				<xsl:text>;;&#xa;</xsl:text>
			</xsl:when>
			<xsl:otherwise>
				<xsl:text disable-output-escaping="yes">
language => </xsl:text>

				<xsl:value-of select="mods:languageTerm"/>
				<xsl:text>;;&#xa;</xsl:text>
			</xsl:otherwise>

		</xsl:choose>

	</xsl:template>

	<xsl:template match="mods:abstract">
		<xsl:text disable-output-escaping="yes">
abstract => </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template match="mods:subject">

		<xsl:text disable-output-escaping="yes">
keywords => </xsl:text>

		<xsl:value-of select="mods:topic"/>

		<xsl:text>;;&#xa;</xsl:text>


	</xsl:template>
	<xsl:template match="mods:note">



		<xsl:text disable-output-escaping="yes">
notes => </xsl:text>
		<xsl:value-of select="."/>

		<xsl:text>\n;;&#xa;</xsl:text>



	</xsl:template>
	<xsl:template match="mods:typeOfResource">
		<xsl:text disable-output-escaping="yes">
typeofresource => </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>
	<xsl:template match="mods:genre">
		<xsl:variable name="type" select="translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz')"/>

		<xsl:text disable-output-escaping="yes">
TYPE => </xsl:text>
		<xsl:choose>
			<xsl:when test="$type = 'sound'">
				<xsl:text>audio book</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'composition'">
				<xsl:text>composition</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'musical composition'">
				<xsl:text>musical</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'opera'">
				<xsl:text>opera</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'sound recording'">
				<xsl:text>radio</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'motion picture'">
				<xsl:text>movie</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'filmstrip'">
				<xsl:text>television</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'dance'">
				<xsl:text>dance</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'book'">
				<xsl:text>book whole</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'book whole'">
				<xsl:text>book whole</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'book chapter'">
				<xsl:text>book chapter</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'article'">
				<xsl:text>journal article</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'newspaper'">
				<xsl:text>newspaper article</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'comic'">
				<xsl:text>comic</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'manuscript'">
				<xsl:text>manuscript</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'theater'">
				<xsl:text>theater</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'text'">
				<xsl:text>book whole</xsl:text>
			</xsl:when>
			<xsl:when test="$type = 'tekst'">
				<xsl:text>book whole</xsl:text>
			</xsl:when>
			<xsl:otherwise>
				<xsl:text>miscellaneous</xsl:text>
			</xsl:otherwise>
		</xsl:choose>

		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template match="mods:part/mods:extent[@unit = 'page']">
		<xsl:text disable-output-escaping="yes">
pages => </xsl:text>
		<xsl:value-of select="/mods:modsCollection/mods:mods/mods:part/mods:extent"/>
		<!--<xsl:value-of select="mods:part/mods:extent/mods:start"/>
		<xsl:text>-</xsl:text>
		<xsl:value-of select="mods:part/mods:extent/mods:end"/>-->
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template match="mods:location">
		<xsl:text disable-output-escaping="yes">
location => </xsl:text>
		<xsl:value-of select="mods:physicalLocation"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
signature => </xsl:text>
		<xsl:value-of select="mods:shelfLocator"/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template match="mods:accessCondition">
		<xsl:text disable-output-escaping="yes">
ph_lizenz => </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>
	<xsl:template match="mods:relatedItem[@type = 'otherVersion']">
		<xsl:text disable-output-escaping="yes">
publisher => </xsl:text>
		<xsl:value-of select="mods:originInfo/mods:publisher"/>
		<xsl:text>;;&#xa;</xsl:text>


		<xsl:for-each select="mods:titleInfo">
			<xsl:text disable-output-escaping="yes">
orig_title => </xsl:text>
			<xsl:value-of select="mods:title"/>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:for-each>
		<xsl:for-each select="mods:originInfo">
			<xsl:text disable-output-escaping="yes">
year_original_title => </xsl:text>
			<xsl:value-of select="mods:dateIssued"/>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:for-each>

		<xsl:for-each select="mods:originInfo">
			<xsl:text disable-output-escaping="yes">
language_original => </xsl:text>
			<xsl:value-of select="mods:language/mods:languageTerm"/>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:for-each>

	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'host']">




		<xsl:text disable-output-escaping="yes">
corporate => </xsl:text>

		<xsl:choose>
			<!-- 1/04 fix -->
			<xsl:when test="mods:name[@type = 'corporate']/mods:namePart[@type = 'family']">

				<xsl:value-of select="mods:namePart[@type = 'family']"/>
				<xsl:value-of select="mods:namePart[@type = 'given']"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="mods:name[@type = 'corporate']/mods:namePart"/>
			</xsl:otherwise>
		</xsl:choose>



		<xsl:text>;;&#xa;</xsl:text>


		<xsl:text disable-output-escaping="yes">
conference => </xsl:text>
		<xsl:choose>
			<!-- 1/04 fix -->
			<xsl:when test="mods:name[@type = 'conference']/mods:namePart[@type = 'family']">

				<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'family']"/>
				<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'given']"/>

			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart"/>
			</xsl:otherwise>
		</xsl:choose>
		<xsl:text>;;&#xa;</xsl:text>



		<xsl:text disable-output-escaping="yes">
publication => </xsl:text>
		<xsl:value-of select="mods:titleInfo/mods:title"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
abbrev_journal => </xsl:text>
		<xsl:value-of select="mods:titleInfo[@type = 'abbreviated']/mods:title"/>
		<xsl:text>;;&#xa;</xsl:text>

		<xsl:text disable-output-escaping="yes">
year => </xsl:text>
		<xsl:value-of select="mods:originInfo/mods:dateCreated"/>
		<xsl:text>;;&#xa;</xsl:text>

		<xsl:text disable-output-escaping="yes">
year_original_title => </xsl:text>
		<xsl:value-of select="mods:originInfo/mods:dateIssued"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
publisher => </xsl:text>
		<xsl:value-of select="mods:originInfo/mods:publisher"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
edition => </xsl:text>
		<xsl:value-of select="mods:originInfo/mods:edition"/>
		<xsl:text>;;&#xa;</xsl:text>

		<xsl:text disable-output-escaping="yes">
volume => </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:number"/>
		<xsl:text>;;&#xa;</xsl:text>

		<xsl:text disable-output-escaping="yes">
issue => </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:number"/>
		<xsl:text>;;&#xa;</xsl:text>
		<!--
                <xsl:text disable-output-escaping="yes">
        pages => </xsl:text>
                <xsl:choose>
                    <xsl:when test="mods:part/mods:extent/mods:start and mods:part/mods:extent/mods:end">
                        <xsl:value-of select="mods:part/mods:extent/mods:start"/>
                        <xsl:text>-</xsl:text>
                        <xsl:value-of select="mods:part/mods:extent/mods:end"/><xsl:text>;;&#xa;</xsl:text>
                    </xsl:when>
                    <xsl:otherwise>
                        <xsl:value-of select="mods:part/mods:extent[@unit='page']"/><xsl:text>;;&#xa;</xsl:text>
                    </xsl:otherwise>
                </xsl:choose>
        -->
		<xsl:text disable-output-escaping="yes">
genre => </xsl:text>
		<xsl:value-of select="mods:genre"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
issbn => </xsl:text>
		<xsl:value-of select="mods:identifier[@type = 'isbn']"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:value-of select="mods:identifier[@type = 'issn']"/>
	</xsl:template>
	<xsl:template match="mods:recordInfo">
		<xsl:text disable-output-escaping="yes">
year_original_title => </xsl:text>
		<xsl:value-of select="mods:recordCreationDate"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:for-each select="mods:recordIdentifier">
			<xsl:text disable-output-escaping="yes">
identifier => </xsl:text>
			<xsl:value-of select="./@source"/>
			<xsl:text> - </xsl:text>
			<xsl:value-of select="."/>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:for-each>
		<xsl:text disable-output-escaping="yes">
notes => </xsl:text>
		<xsl:value-of select="mods:recordOrigin"/>
		<xsl:text>\n;;&#xa;</xsl:text>

	</xsl:template>


	<xsl:template match="mods:relatedItem">







		<xsl:text disable-output-escaping="yes">
corporate => </xsl:text>
		<xsl:choose>
			<xsl:when test="mods:name[@type = 'corporate']/mods:namePart[@type = 'family'] != ''">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
						<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
						<xsl:text disable-output-escaping="yes">, </xsl:text>
						<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
						<xsl:text disable-output-escaping="yes"> </xsl:text>
						<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][2]"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'family']"/>
						<xsl:text disable-output-escaping="yes">, </xsl:text>
						<xsl:value-of disable-output-escaping="yes" select="mods:namePart[@type = 'given'][1]"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of disable-output-escaping="yes" select="mods:name[@type = 'corporate']/mods:namePart"/>
			</xsl:otherwise>
		</xsl:choose>



		<xsl:text>;;&#xa;</xsl:text>

		<xsl:text disable-output-escaping="yes">
conference => </xsl:text>


		<xsl:choose>
			<!-- 1/04 fix -->
			<xsl:when test="mods:name[@type = 'conference']/mods:namePart[@type = 'family']">

				<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'family']"/>
				<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'given']"/>

			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart"/>
			</xsl:otherwise>
		</xsl:choose>


		<xsl:text>;;&#xa;</xsl:text>


		<xsl:text disable-output-escaping="yes">
genre => </xsl:text>

		<xsl:value-of select="mods:genre"/>
		<xsl:text>;;&#xa;</xsl:text>


		<xsl:for-each select="mods:physicalDescription">

			<xsl:text disable-output-escaping="yes">
physical_description => </xsl:text>
			<xsl:value-of select="."/>
			<xsl:text>;;&#xa;</xsl:text>
		</xsl:for-each>

		<xsl:text disable-output-escaping="yes">
identifier => </xsl:text>
		<xsl:value-of select="mods:identifier/@source"/>
		<xsl:value-of select="mods:identifier/@type"/>
		<xsl:text> - </xsl:text>
		<xsl:value-of select="mods:identifier"/>
		<xsl:text>;;&#xa;</xsl:text>





	</xsl:template>
	<xsl:template match="mods:relatedItem[@type = 'series']">

		<xsl:text disable-output-escaping="yes">
series_editor => </xsl:text>
		<xsl:for-each select="mods:name/mods:namePart">

			<xsl:if test="@type = 'family'">
				<namePart type="family">
					<xsl:value-of select="."/>
				</namePart>
			</xsl:if>
			<xsl:if test="@type = 'given'">
				<namePart type="given">
					<xsl:value-of select="."/>
				</namePart>
			</xsl:if>

		</xsl:for-each>
		<xsl:text>;;&#xa;</xsl:text>

		<xsl:text disable-output-escaping="yes">
series_title => </xsl:text>
		<xsl:value-of select="mods:titleInfo/mods:title"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
abbrev_series_title => </xsl:text>
		<xsl:value-of select="mods:titleInfo[@type = 'abbreviated']/mods:title"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
series_volume => </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:number"/>
		<xsl:text>;;&#xa;</xsl:text>
		<xsl:text disable-output-escaping="yes">
series_issue => </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:number"/>
		<xsl:text>;;&#xa;</xsl:text>

	</xsl:template>
	<xsl:template match="mods:physicalDescription">

		<xsl:text disable-output-escaping="yes">
physical_description => </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>

	</xsl:template>

	<xsl:template match="mods:identifier[@type = 'citekey']">
		<xsl:text disable-output-escaping="yes">
citekey => </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>
	<xsl:template match="mods:identifier[@type = 'local']">
		<xsl:text disable-output-escaping="yes">
call_number => </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>
	</xsl:template>
	<xsl:template match="mods:identifier">

		<xsl:text disable-output-escaping="yes">
identifier => </xsl:text>
		<xsl:value-of select="./@source"/>
		<xsl:value-of select="./@type"/>
		<xsl:text> - </xsl:text>
		<xsl:value-of select="."/>
		<xsl:text>;;&#xa;</xsl:text>

	</xsl:template>
</xsl:stylesheet>
