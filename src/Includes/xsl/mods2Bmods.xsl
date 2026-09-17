<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output omit-xml-declaration="yes" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:template match="node() | @*">
		<xsl:copy>
			<xsl:apply-templates select="node() | @*"/>
		</xsl:copy>
	</xsl:template>

	<xsl:template match="mods:name">

		<xsl:variable name="au_role" select="'author'"/>
		<xsl:variable name="co_au_role" select="'(author)'"/>
		<xsl:variable name="au_cd" select="'aut'"/>
		<xsl:variable name="ed_role" select="'editor'"/>
		<xsl:variable name="co_ed_role" select="'(editor)'"/>
		<xsl:variable name="ed_cd" select="'edt'"/>
		<xsl:variable name="tr_role" select="'translator'"/>
		<xsl:variable name="co_tr_role" select="'(translator)'"/>
		<xsl:variable name="tr_cd" select="'trl'"/>
		<xsl:variable name="pr_role" select="'producer'"/>
		<xsl:variable name="co_pr_role" select="'(producer)'"/>
		<xsl:variable name="pr_cd" select="'pro'"/>
		<xsl:variable name="ac_role" select="'actor'"/>
		<xsl:variable name="co_ac_role" select="'(actor)'"/>
		<xsl:variable name="ac_cd" select="'act'"/>
		<xsl:variable name="sc_role" select="'screenwriter'"/>
		<xsl:variable name="co_sc_role" select="'(screenwriter)'"/>
		<xsl:variable name="sc_cd" select="'aus'"/>
		<xsl:variable name="co_role" select="'composer'"/>
		<xsl:variable name="co_co_role" select="'(composer)'"/>
		<xsl:variable name="co_cd" select="'cmp'"/>
		<xsl:variable name="ch_role" select="'choreographer'"/>
		<xsl:variable name="co_ch_role" select="'(choreographer)'"/>
		<xsl:variable name="ch_cd" select="'chr'"/>
		<xsl:variable name="di_role" select="'director'"/>
		<xsl:variable name="co_di_role" select="'(director)'"/>
		<xsl:variable name="di_cd" select="'dir'"/>
		<xsl:variable name="il_role" select="'illustrator'"/>
		<xsl:variable name="co_il_role" select="'(illustrator)'"/>
		<xsl:variable name="il_cd" select="'ill'"/>

		<xsl:variable name="npF" select="'&#10;&lt;name type=&#34;personal&#34;&gt;&#10;&lt;namePart type=&#34;family&#34;&gt;'"/>
		<xsl:variable name="npG" select="'&lt;/namePart&gt;&#10;&lt;namePart type=&#34;given&#34;&gt;'"/>
		<xsl:variable name="npGc" select="'&lt;/namePart&gt;&#10;'"/>
		<xsl:variable name="npS" select="'&#10;&lt;name type=&#34;personal&#34;&gt;&#10;&lt;namePart&gt;'"/>
		<xsl:variable name="rttS" select="'&lt;role&gt;&#10;&lt;roleTerm authority=&#34;marcrelator&#34; type=&#34;text&#34;&gt;'"/>
		<xsl:variable name="rtcS" select="'&lt;/roleTerm&gt;&#10;&lt;roleTerm authority= &#34;marcrelator&#34; type=&#34;code&#34; &gt;'"/>
		<xsl:variable name="rtE" select="'&lt;/roleTerm&gt;&#10;&lt;/role&gt;&#10;&lt;/name&gt;'"/>

		<xsl:variable name="OrigTitle" select="mods:relatedItem[@type = 'otherVersion']/mods:titleInfo/mods:title"/>

		<xsl:choose>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'author' or mods:role/mods:roleTerm[@type = 'code'] = 'aut'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_au_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $au_role, $rtcS, $au_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_au_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $au_role, $rtcS, $au_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_au_role, $npGc, $rttS, $au_role, $rtcS, $au_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'editor' or mods:role/mods:roleTerm[@type = 'code'] = 'edt'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_ed_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $ed_role, $rtcS, $ed_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_ed_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $ed_role, $rtcS, $ed_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_ed_role, $npGc, $rttS, $ed_role, $rtcS, $ed_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>

			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'translator' or mods:role/mods:roleTerm[@type = 'code'] = 'trl'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_tr_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $tr_role, $rtcS, $tr_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_tr_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $tr_role, $rtcS, $tr_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_tr_role, $npGc, $rttS, $tr_role, $rtcS, $tr_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'producer' or mods:role/mods:roleTerm[@type = 'code'] = 'pro'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_pr_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $pr_role, $rtcS, $pr_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_pr_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $pr_role, $rtcS, $pr_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_pr_role, $npGc, $rttS, $pr_role, $rtcS, $pr_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'actor' or mods:role/mods:roleTerm[@type = 'code'] = 'act'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_ac_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $ac_role, $rtcS, $ac_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_ac_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $ac_role, $rtcS, $ac_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_ac_role, $npGc, $rttS, $ac_role, $rtcS, $ac_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'txtwriter' or mods:role/mods:roleTerm[@type = 'code'] = 'aus'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_sc_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $sc_role, $rtcS, $sc_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_sc_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $sc_role, $rtcS, $sc_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_sc_role, $npGc, $rttS, $sc_role, $rtcS, $sc_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'composer' or mods:role/mods:roleTerm[@type = 'code'] = 'com'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_co_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $co_role, $rtcS, $co_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_co_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $co_role, $rtcS, $co_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_co_role, $npGc, $rttS, $co_role, $rtcS, $co_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'choreographer' or mods:role/mods:roleTerm[@type = 'code'] = 'chr'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_ch_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $ch_role, $rtcS, $ch_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_ch_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $ch_role, $rtcS, $ch_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_ch_role, $npGc, $rttS, $ch_role, $rtcS, $ch_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'director' or mods:role/mods:roleTerm[@type = 'code'] = 'dir'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_di_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $di_role, $rtcS, $di_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_di_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $di_role, $rtcS, $di_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_di_role, $npGc, $rttS, $di_role, $rtcS, $di_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:when test="mods:role/mods:roleTerm[@type = 'text'] = 'illustrator' or mods:role/mods:roleTerm[@type = 'code'] = 'ill'">
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_il_role, $npG, mods:namePart[@type = 'given'][1], $npG, mods:namePart[@type = 'given'][2], $npGc, $rttS, $il_role, $rtcS, $il_cd, $rtE)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="concat($npF, mods:namePart[@type = 'family'], $co_il_role, $npG, mods:namePart[@type = 'given'][1], $npGc, $rttS, $il_role, $rtcS, $il_cd, $rtE)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="concat($npS, mods:namePart, $co_il_role, $npGc, $rttS, $il_role, $rtcS, $il_cd, $rtE)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>

			<xsl:otherwise> </xsl:otherwise>
		</xsl:choose>

	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'otherVersion']">
		<xsl:text disable-output-escaping="yes">
&lt;note&gt;Translation of: </xsl:text>
		<xsl:value-of select="mods:titleInfo/mods:title"/>
		<xsl:text disable-output-escaping="yes">, </xsl:text>
		<xsl:value-of select="mods:originInfo/mods:dateIssued"/>
		<xsl:text disable-output-escaping="yes">&lt;/note&gt;
</xsl:text>
	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'series']">
		<xsl:text disable-output-escaping="yes">
&lt;note&gt;Series: </xsl:text>
		<xsl:value-of select="mods:titleInfo/mods:title"/>
		<xsl:text disable-output-escaping="yes">. Vol.: </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:number"/>
		<xsl:text disable-output-escaping="yes">. Nr.: </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:caption"/>
		<xsl:text disable-output-escaping="yes">. Issue: </xsl:text>
		<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:number"/>
		<xsl:text disable-output-escaping="yes">&lt;/note&gt;
</xsl:text>
	</xsl:template>


</xsl:stylesheet>
