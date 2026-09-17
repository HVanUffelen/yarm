<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink"
	xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
	exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:template match="mods:name">

		<xsl:param name="aut"/>
		<xsl:param name="Code"/>
		<xsl:param name="Text"/>

		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p + 1"/>
		<xsl:variable name="countname" select="count(../mods:name)"/>

		<xsl:choose>
			<xsl:when
				test="mods:role/mods:roleTerm[@type = 'text'] = $Text or mods:role/mods:roleTerm[@type = 'code'] = $Code">
				<xsl:value-of select="$aut"/>
				<xsl:choose>
					<xsl:when test="mods:namePart[@type = 'family'] != ''">
						<xsl:choose>
							<xsl:when test="mods:namePart[@type = 'given'][2] != ''">
								<xsl:value-of disable-output-escaping="yes"
									select="mods:namePart[@type = 'family']"/>
								<xsl:text disable-output-escaping="yes">, </xsl:text>
								<xsl:value-of disable-output-escaping="yes"
									select="mods:namePart[@type = 'given'][1]"/>
								<xsl:text disable-output-escaping="yes"> </xsl:text>
								<xsl:value-of disable-output-escaping="yes"
									select="mods:namePart[@type = 'given'][2]"/>
							</xsl:when>
							<xsl:otherwise>
								<xsl:value-of disable-output-escaping="yes"
									select="mods:namePart[@type = 'family']"/>
								<xsl:if test="mods:namePart[@type = 'given'][1]">
									<xsl:text disable-output-escaping="yes">, </xsl:text>
									<xsl:value-of disable-output-escaping="yes"
										select="mods:namePart[@type = 'given'][1]"/>
								</xsl:if>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of disable-output-escaping="yes" select="mods:namePart"/>
					</xsl:otherwise>
				</xsl:choose>

				<xsl:choose>
					<!--<xsl:when test="$Code = 'ctb' or $Code = 'oth'">
						<xsl:choose>
							<xsl:when test="mods:nameIdentifier">
								<xsl:value-of
									select="concat(' (Contributor)', ' **nameId = ', mods:nameIdentifier, $end)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<!-\-<xsl:value-of select="concat(' (Contributor)', mods:nameIdentifier, $end)"/>-\->
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
					<xsl:otherwise>
						<xsl:choose>-->
					<xsl:when test="mods:nameIdentifier">
						<xsl:value-of select="concat(' **nameId = ', mods:nameIdentifier, $end)"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="concat(mods:nameIdentifier, $end)"/>
					</xsl:otherwise>
					<!--</xsl:choose>
					</xsl:otherwise>-->
				</xsl:choose>
			</xsl:when>

		</xsl:choose>
	</xsl:template>

	<xsl:template match="mods:titleInfo">

		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>
		<xsl:variable name="countname" select="count(../mods:titleInfo[@type = 'alternative'])"/>
		<xsl:variable name="pNumber" select="mods:partNumber"/>
		<xsl:variable name="pName" select="mods:partName"/>
		<xsl:variable name="subTitle" select="mods:subTitle"/>

		<xsl:variable name="nonSort">
			<xsl:choose>
				<xsl:when test="mods:nonSort">
					<xsl:choose>
						<xsl:when test="contains(mods:nonSort, '  ')">
							<xsl:value-of select="concat(substring-before(mods:nonSort, '  '), ' ')"
							/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="mods:nonSort"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="''"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>

		<xsl:variable name="del">
			<xsl:choose>
				<xsl:when test="(mods:partNumber or mods:partName) and $output = 'YARM'">
					<xsl:choose>
						<xsl:when test="mods:subTitle">
							<xsl:value-of select="'. '"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="' - '"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="' '"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>

		<xsl:variable name="title">
			<xsl:choose>
				<xsl:when test="mods:subTitle and $output != 'YARM'">
					<xsl:value-of select="concat(mods:title, ' : ', mods:subTitle)"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="mods:title"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>


		<xsl:choose>
			<xsl:when test="not(@type)">
				<xsl:if test="mods:title">
					<xsl:if test="not(@type)">
						<xsl:call-template name="pNpName">
							<xsl:with-param name="label" select="$ti"/>
							<xsl:with-param name="brLeft" select="''"/>
							<xsl:with-param name="brRight" select="''"/>
							<xsl:with-param name="del" select="$del"/>
							<xsl:with-param name="ti" select="concat($nonSort, $title)"/>
							<xsl:with-param name="pNumber" select="mods:partNumber"/>
							<xsl:with-param name="pName" select="mods:partName"/>
						</xsl:call-template>
						<xsl:if test="mods:subTitle and $output = 'YARM'">
							<xsl:value-of select="concat($sti, mods:subTitle, $end)"/>
						</xsl:if>
					</xsl:if>
				</xsl:if>
			</xsl:when>

			<xsl:when test="@type = 'uniform'">
				<xsl:call-template name="pNpName">
					<xsl:with-param name="label" select="$op"/>
					<xsl:with-param name="brLeft" select="''"/>
					<xsl:with-param name="brRight" select="''"/>
					<xsl:with-param name="del" select="$del"/>
					<xsl:with-param name="ti" select="mods:title"/>
					<xsl:with-param name="pNumber" select="mods:partNumber"/>
					<xsl:with-param name="pName" select="mods:partName"/>
				</xsl:call-template>
			</xsl:when>
		</xsl:choose>
	</xsl:template>

	<xsl:template name="pNpName">
		<xsl:param name="ti"/>
		<xsl:param name="label"/>
		<xsl:param name="pNumber"/>
		<xsl:param name="pName"/>
		<xsl:param name="brLeft"/>
		<xsl:param name="brRight"/>
		<xsl:param name="del"/>


		<xsl:choose>
			<xsl:when test="$pNumber != '' and not($pName)">
				<xsl:value-of
					select="concat($label, $brLeft, $ti, $del, $pNumber, $brRight, $end)"
				/>
			</xsl:when>
			<xsl:when test="$pNumber != '' and $pName != ''">
				<xsl:value-of
					select="concat($label, $brLeft, $ti, $del, $pNumber, '. ', $pName, $brRight, $end)"
				/>
			</xsl:when>
			<xsl:when test="not($pNumber) and $pName != ''">
				<xsl:value-of select="concat($label, $brLeft, $ti, '. ', $pName, $brRight, $end)"/>
			</xsl:when>
			<xsl:when test="not($pNumber) and not($pName)">
				<xsl:value-of select="concat($label, $brLeft, $ti, $brRight, $end)"/>
			</xsl:when>
		</xsl:choose>
	</xsl:template>

	<xsl:template match="mods:originInfo">

		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>
		<xsl:variable name="hasPublicationOrigin"
			select="../mods:originInfo[not(@eventType = 'manufacturer') and (mods:dateCreated or mods:dateIssued or mods:publisher or mods:place/mods:placeTerm[@type = 'text'])]"/>


		<xsl:if test="not(@eventType = 'manufacturer') or not($hasPublicationOrigin)">

		<xsl:if test="mods:publisher">
			<xsl:value-of select="$pb"/>
			<xsl:for-each select="mods:publisher">
				<xsl:value-of select="current()"/>
				<xsl:if test="position() &lt; last()">
					<xsl:value-of select="', '"/>
				</xsl:if>
			</xsl:for-each>
			<xsl:value-of select="$end"/>
		</xsl:if>

		<xsl:if test="mods:place/mods:placeTerm[@type = 'text']">
			<xsl:value-of select="$cy"/>
			<xsl:for-each select="mods:place/mods:placeTerm[@type = 'text']">
				<xsl:value-of select="current()"/>
				<xsl:if test="position() &lt; last()">
					<xsl:value-of select="', '"/>
				</xsl:if>
			</xsl:for-each>
			<xsl:value-of select="$end"/>
		</xsl:if>


		<xsl:if test="mods:edition">

			<xsl:choose>
				<xsl:when test="string(number(substring-before(mods:edition, '.'))) = 'NaN'">
					<xsl:choose>
						<xsl:when
							test="contains(mods:edition, 'Blindendr.') or contains(mods:edition, 'Ausg.') or contains(mods:edition, 'Textbuch')">
							<xsl:value-of select="concat($n1, mods:edition, $end)"/>
						</xsl:when>
						<xsl:when test="contains(mods:edition, '[')">
							<xsl:choose>
								<xsl:when test="$et != 'Skip' and contains(mods:edition, '.')">
									<xsl:value-of select="concat($et, substring-before(substring-before(substring-after(mods:edition, '['), ']'), '.'), $end)"
									/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:if
										test="string(number(substring-before(substring-after(mods:edition, '['), ']'))) != 'NaN'">
										<xsl:value-of
											select="concat($et, substring-before(substring-after(mods:edition, '['), ']'), $end)"
										/>
									</xsl:if>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
						<xsl:otherwise>
							<xsl:choose>
								<xsl:when test="string(number(mods:edition)) != 'NaN'">
									<xsl:value-of select="concat($et, mods:edition, $end)"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($n1, 'Edition: ', mods:edition, $end)"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:choose>
						<xsl:when test="$et != 'Skip' and contains(mods:edition, '.')">
							<xsl:value-of
								select="concat($et, substring-before(mods:edition, '.'), $end)"/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="concat($et, mods:edition, $end)"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:otherwise>
			</xsl:choose>

		</xsl:if>

		<xsl:choose>

			<xsl:when test="mods:dateCreated or mods:dateIssued">
				<xsl:choose>
					<xsl:when test="mods:dateCreated">
						<xsl:value-of select="concat($py, mods:dateCreated, $end)"/>
					</xsl:when>
					<xsl:when test="mods:dateIssued">
						<xsl:choose>
							<xsl:when test="mods:dateIssued[@encoding = 'marc']">
								<xsl:value-of select="concat($py, mods:dateIssued[@encoding], $end)"
								/>
							</xsl:when>
							<xsl:otherwise>
								<!--<xsl:choose>
								<xsl:when test="string(number( mods:dateIssued)) = 'NaN'">
									<xsl:if test="contains(mods:dateIssued, '[') and contains(mods:dateIssued, ']')">
										<xsl:if test="string(number(substring-after(substring-before(mods:dateIssued, ']'), '['))) != 'NaN'">
											<xsl:value-of select="concat($py, substring-after(substring-before(mods:dateIssued, ']'), '['), $end)"/>
										</xsl:if>
									</xsl:if>
								</xsl:when>
									<xsl:otherwise>
										<xsl:value-of select="concat($py, mods:dateIssued, $end)"/>
									</xsl:otherwise>
								</xsl:choose>-->
								<xsl:value-of select="concat($py, mods:dateIssued, $end)"/>
							</xsl:otherwise>
						</xsl:choose>
					</xsl:when>
				</xsl:choose>
			</xsl:when>
			<xsl:when test="mods:dateOther and not(mods:dateCreated or mods:dateIssued)">
				<xsl:value-of select="concat($py, mods:dateOther, $end)"/>
			</xsl:when>
		</xsl:choose>
		</xsl:if>
	</xsl:template>

	<xsl:template match="mods:language">
		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>
		<xsl:variable name="countname" select="count(../mods:language)"/>

		<xsl:choose>
			<xsl:when
				test="../mods:language[$p]/@objectPart != '' and ../mods:language[$p]/@objectPart != 'und'">
				<xsl:value-of select="concat($la2, mods:languageTerm)"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:if test="mods:languageTerm != 'und'">
					<xsl:value-of select="concat($la, mods:languageTerm)"/>
				</xsl:if>
			</xsl:otherwise>
		</xsl:choose>

		<xsl:value-of select="$end"/>

	</xsl:template>


	<xsl:template match="mods:abstract">
		<xsl:value-of select="concat($ab, ., $end)"/>
	</xsl:template>

	<xsl:template match="mods:part">
		<xsl:choose>
			<xsl:when test="mods:part/mods:extent/mods:start or mods:part/mods:extent/mods:end">
				<xsl:if test="mods:part/mods:extent/mods:start">
					<xsl:if test="mods:part/mods:extent/mods:start != ''">
						<xsl:value-of select="concat($c6, mods:part/mods:extent/mods:start)"/>
					</xsl:if>
					<xsl:if test="mods:part/mods:extent/mods:end != ''">
						<xsl:value-of select="concat(' - ', mods:part/mods:extent/mods:end, $end)"/>
					</xsl:if>
				</xsl:if>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="concat($c6, ., $end)"/>
				<!--<xsl:value-of select="concat($c6, mods:part/mods:extent, $end)"/>-->
			</xsl:otherwise>
		</xsl:choose>

		<xsl:if test="not(mods:part/mods:extent)">
			<!--<xsl:if test="$output = 'CSV'">
                <xsl:value-of select="$emp"/>
            </xsl:if>-->
		</xsl:if>

	</xsl:template>

	<xsl:template match="mods:subject">
		<xsl:variable name="p" select="position()"/>
		<xsl:if
			test="../mods:subject[$p]/mods:topic or ../mods:subject[$p]/mods:genre or ../mods:subject[$p]/mods:geographic">
			<xsl:value-of select="$kw"/>
			<xsl:for-each select="../mods:subject[$p]/mods:geographic">
				<xsl:value-of select="current()"/>
				<xsl:if test="position() &lt; last()">
					<xsl:value-of select="', '"/>
				</xsl:if>
			</xsl:for-each>
			<xsl:if
				test="count(../mods:subject[$p]/mods:geographic) &gt; 0 and count(../mods:subject[$p]/mods:topic) &gt; 0">
				<xsl:value-of select="', '"/>
			</xsl:if>
			<xsl:for-each select="../mods:subject[$p]/mods:topic">
				<xsl:value-of select="current()"/>
				<xsl:if test="position() &lt; last()">
					<xsl:value-of select="', '"/>
				</xsl:if>
			</xsl:for-each>
			<xsl:if
				test="(count(../mods:subject[$p]/mods:geographic) &gt; 0 or count(../mods:subject[$p]/mods:topic) &gt; 0) and count(../mods:subject[$p]/mods:genre) &gt; 0">
				<xsl:value-of select="', '"/>
			</xsl:if>
			<xsl:for-each select="../mods:subject[$p]/mods:genre">
				<xsl:value-of select="current()"/>
				<xsl:if test="position() &lt; last()">
					<xsl:value-of select="', '"/>
				</xsl:if>
			</xsl:for-each>
			<xsl:value-of select="$end"/>
		</xsl:if>

	</xsl:template>

	<xsl:template match="mods:note">
		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>

		<xsl:variable name="countname" select="count(../mods:note)"/>

		<xsl:if test="$n1 != 'Skip'">
			<xsl:if test="$p = '1'">
				<xsl:choose>
					<xsl:when test="@type = 'statement of responsibility'">
						<xsl:value-of select="concat($n1, 'Statement of responsibility : ', .)"/>
					</xsl:when>
					<xsl:when test="@type = 'bibliography'">
						<xsl:value-of select="concat($n1, 'Bibliography: ', .)"/>
					</xsl:when>
					<xsl:when test="@type = 'terms of availability'">
						<xsl:variable name="tOfA" select="substring-after(., ': ')"/>
						<xsl:value-of select="concat($n1, 'terms of availability: ', $tOfA)"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="concat($n1, .)"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:if>
			<xsl:if test="$p != '1'">
				<xsl:choose>
					<xsl:when test="@type = 'statement of responsibility'">
						<xsl:value-of select="concat('Statement of responsibility : ', .)"/>
					</xsl:when>
					<xsl:when test="@type = 'bibliography'">
						<xsl:value-of select="concat('Bibliography: ', .)"/>
					</xsl:when>
					<xsl:when test="@type = 'terms of availability'">
						<xsl:value-of select="concat('Terms of availability: ', .)"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="concat(., '')"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:if>
			<xsl:choose>
				<xsl:when test="$countname &gt; $i">
					<xsl:value-of select="$spc"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="$emp"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:if>

		<xsl:choose>
			<xsl:when test="$output = 'YARM'">
				<xsl:value-of select="concat('', '')"/>
			</xsl:when>
		</xsl:choose>
	</xsl:template>


	<xsl:template match="mods:tableOfContents">
		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>

		<xsl:if test="$n1 != 'Skip'">
			<xsl:choose>
				<xsl:when test="../mods:tableOfContents">
					<xsl:value-of
						select="concat($n1, 'TableOfContents: ', ../mods:tableOfContents[$p], $end)"
					/>
				</xsl:when>
			</xsl:choose>
		</xsl:if>
	</xsl:template>


	<xsl:template match="mods:location">

		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>

		<xsl:variable name="countname" select="count(../mods:location/mods:url)"/>

		<xsl:choose>
			<xsl:when test="mods:sourceLibrary">
				<xsl:if test="mods:sourceLibrary and $av2 != 'Skip'">
					<xsl:value-of select="concat($av2, mods:sourceLibrary, $end)"/>
				</xsl:if>
			</xsl:when>
			<xsl:when test="mods:physicalLocation">
				<xsl:if test="mods:physicalLocation and $av != 'Skip'">
					<xsl:value-of select="concat($av, mods:physicalLocation, $end)"/>
				</xsl:if>
			</xsl:when>
			<xsl:when test="mods:shelfLocator">
				<xsl:if test="mods:shelfLocator and $c1 != 'Skip'">
					<xsl:value-of select="concat($c1, mods:shelfLocator, $end)"/>
				</xsl:if>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:url">
				<xsl:variable name="set" select="mods:url"/>
				<xsl:variable name="count" select="count($set)"/>
				<xsl:for-each select="$set">
					<xsl:if test="(position() &lt; $count)">
						<xsl:value-of
							select="concat($id, 'url -> ', ./@displayLabel, '. Url: ', ., $del)"/>
					</xsl:if>
					<xsl:if test="(position() = $count)">
						<xsl:choose>
							<xsl:when test=". != ''">
								<xsl:value-of
									select="concat($id, 'url -> ', ./@displayLabel, '. Url: ', ., $end)"
								/>
							</xsl:when>
						</xsl:choose>
					</xsl:if>
				</xsl:for-each>
			</xsl:when>
		</xsl:choose>
	</xsl:template>

	<xsl:template match="mods:accessCondition">
		<xsl:if test="$c2 != 'Skip'">
			<xsl:value-of select="concat($c2, ., $end)"/>
		</xsl:if>
	</xsl:template>

	<xsl:template match="mods:genre">
		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>
		<xsl:variable name="countname" select="count(../mods:genre[not(@*)])"/>

		<xsl:if test="not(@type) and ../mods:genre[$p] != ''">
			<xsl:value-of select="concat($m3, ../mods:genre[$p], $end)"/>
		</xsl:if>

	</xsl:template>


	<xsl:template match="mods:identifier">
		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>
		<xsl:variable name="countname" select="count(../mods:identifier)"/>

		<xsl:choose>
			<xsl:when test="$output = 'RIS' and translate(./@type, 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ') = 'DOI'">
				<xsl:value-of select="concat('&#xa;DO  - ', ., $end)"/>
			</xsl:when>
			<xsl:when test="./@type != ''">
				<xsl:value-of select="concat($id, ./@type, ' -> ', ., $end)"/>
			</xsl:when>
		</xsl:choose>

	</xsl:template>

	<xsl:template match="mods:physicalDescription">
		<xsl:variable name="txt" select="''"/>
		<xsl:variable name="apos" select='"&apos;"'/>
		<xsl:variable name="cntnt" select="../mods:physicalDescription/mods:extent[1]"/>

		<xsl:variable name="terms">
			<xsl:choose>
				<xsl:when test="../mods:note/@type = 'terms of availability'">
					<xsl:value-of
						select="substring-after(../mods:note[@type = 'terms of availability'], ': ')"
					/>"/> </xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="''"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>

		<xsl:variable name="afterPages">
			<xsl:choose>
				<xsl:when
					test="contains($cntnt, ' Seiten, ') and not(contains($cntnt, ' ungezählte'))">
					<xsl:value-of select="substring-after($cntnt, ' Seiten, ')"/>
				</xsl:when>
				<xsl:when
					test="contains($cntnt, ' Seiten') and not(contains($cntnt, ' ungezählte'))">
					<xsl:value-of select="substring-after($cntnt, ' Seiten')"/>
				</xsl:when>				
				<xsl:when
					test="contains($cntnt, ' pagina') and not(contains($cntnt, '  ongenummerde pagina'))">
					<xsl:value-of select="substring-after($cntnt, ' pagina')"/>
				</xsl:when>
				<xsl:when test="contains($cntnt, ' ongenummerde pagina')">
					<xsl:value-of select="substring-after($cntnt, ' ongenummerde pagina')"/>
				</xsl:when>
				<xsl:when
					test="contains($cntnt, 'online resource (') and (contains($cntnt, 'pages') or contains($cntnt, 'p. ')) and contains($cntnt, '(') and contains($cntnt, ')')">
					<xsl:value-of
						select="normalize-space(concat(substring-before($cntnt, ' ('), ' ', substring-after($cntnt, ') ')))"
					/>
				</xsl:when>
				<xsl:when test="contains($cntnt, ' ungezählte')">
					<xsl:choose>
						<xsl:when test="contains($cntnt, ' ungezählte Seiten, ')">
							<xsl:choose>
								<xsl:when
									test="contains(substring-after(substring-after($cntnt, ' ungezählte Seiten, '), ' Seiten, '), 'Seiten, ')">
									<xsl:value-of
										select="substring-after(substring-after(substring-after($cntnt, ' ungezählte Seiten, '), ' Seiten, '), 'Seiten, ')"
									/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of
										select="substring-after(substring-after($cntnt, ' ungezählte Seiten, '), ' Seiten, ')"
									/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
					</xsl:choose>
				</xsl:when>
				<xsl:when test="contains($cntnt, ' S. ')">
					<xsl:value-of select="substring-after($cntnt, ' S. ')"/>
				</xsl:when>
				<xsl:when test="contains($cntnt, ' Bl. ')">
					<xsl:value-of select="substring-after($cntnt, ' Bl. ')"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="''"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>

		<xsl:variable name="pages">
			<xsl:choose>
				<xsl:when test="$afterPages != ''">
					<xsl:variable name="substrbefore" select="substring-before($cntnt, $afterPages)"/>
					<xsl:variable name="strlength" select="string-length($substrbefore)"/>
					<xsl:choose>
						<xsl:when
							test="contains(substring($substrbefore, ($strlength) - 1, 1), ',')">
							<xsl:value-of select="substring($substrbefore, 1, ($strlength) - 2)"/>
						</xsl:when>
						<xsl:when
							test="contains(substring($substrbefore, ($strlength) - 3, 3), 'S.')">
							<xsl:value-of
								select="normalize-space(substring($substrbefore, 1, ($strlength) - 3))"
							/>
						</xsl:when>
						<xsl:when
							test="contains(substring($substrbefore, ($strlength) - 3, 3), 'Bl.')">
							<xsl:value-of
								select="normalize-space(substring($substrbefore, 1, ($strlength) - 1))"
							/>
						</xsl:when>
						<xsl:when
							test="contains(substring($substrbefore, ($strlength) - 6, 7), 'Seiten')">
							<xsl:value-of
								select="normalize-space(substring($substrbefore, 1, ($strlength) - 7))"
							/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="$substrbefore"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:otherwise>
					<xsl:choose>
						<xsl:when test="$cntnt">
							<xsl:choose>
								<xsl:when
									test="contains(substring($cntnt, string-length($cntnt) - 1, 2), 'S.')">
									<xsl:value-of
										select="normalize-space(substring($cntnt, 1, (string-length($cntnt)) - 3))"
									/>
								</xsl:when>
								<xsl:when
									test="contains(substring($cntnt, string-length($cntnt) - 5, 6), 'Seiten')">
									<xsl:value-of
										select="normalize-space(substring($cntnt, 1, (string-length($cntnt)) -7))"
									/>
								</xsl:when>
								<xsl:otherwise>
									<!--<xsl:value-of select="normalize-space($cntnt)"/>-->
									<xsl:value-of select="''"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="''"/>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>

		<xsl:variable name="onlinePages">
			<xsl:choose>
				<xsl:when
					test="contains($cntnt, 'online resource (') and (contains($cntnt, 'pages') or contains($cntnt, 'p. '))">
					<xsl:choose>
						<xsl:when
							test="contains($cntnt, 'online resource (') and (contains($cntnt, 'pages'))">
							<xsl:value-of
								select="normalize-space(substring-before(substring-after($cntnt, 'online resource ('), 'pages)'))"
							/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:choose>
								<xsl:when
									test="contains($cntnt, 'online resource (') and (contains($cntnt, 'p.)'))">
									<xsl:value-of
										select="normalize-space(substring-before(substring-after($cntnt, 'online resource ('), 'p.)'))"
									/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of
										select="normalize-space(substring-before(substring-after($cntnt, 'online resource (p. '), ')'))"
									/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:when test="contains($pages, 'Online-Ressource, ')">
					<xsl:value-of select="substring-after($pages, 'Online-Ressource, ')"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="''"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:variable>

		<xsl:if test="$pages != '' or $onlinePages != ''">
			<xsl:choose>
				<xsl:when test="$pages != '' and $onlinePages = ''">
					<xsl:value-of select="concat($c6, $pages, $end)"/>
				</xsl:when>
				<xsl:when test="$onlinePages != ''">
					<xsl:value-of select="concat($c6, $onlinePages, $end)"/>
				</xsl:when>
			</xsl:choose>
		</xsl:if>

		<xsl:if test="$u2 != 'Skip'">
			<xsl:variable name="set"
				select="../mods:physicalDescription/mods:form[@authority = 'marcform']"/>
			<xsl:variable name="count" select="count($set)"/>

			<xsl:choose>
				<xsl:when test="$terms != ''">
					<xsl:choose>
						<xsl:when test="$afterPages != ''">
							<xsl:value-of select="concat($u2, $afterPages, ' (', $terms, ')', $txt)"
							/>
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="concat($u2, '(', $terms, ')', $txt)"/>
						</xsl:otherwise>
					</xsl:choose>
					<xsl:value-of select="$end"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:choose>
						<xsl:when
							test="contains(../mods:physicalDescription/mods:internetMediaType[1], 'epub') and $afterPages != ''">
							<xsl:value-of
								select="concat($u2, 'Epub - ', ../mods:physicalDescription/mods:extent[1], $afterPages, $txt)"
							/>
						</xsl:when>
						<xsl:when
							test="contains(../mods:physicalDescription/mods:internetMediaType[1], 'application/html') and $afterPages != ''">
							<xsl:value-of
								select="concat($u2, 'application/html - ' , $afterPages, $end)"
							/>
						</xsl:when>
						<xsl:when
							test="contains(../mods:physicalDescription/mods:internetMediaType[1], 'epub') and $afterPages = ''">
							<xsl:value-of
								select="concat($u2, 'Epub', ../mods:physicalDescription/mods:extent[1], $afterPages, $txt)"
							/>
						</xsl:when>
						<xsl:when
							test="contains(../mods:physicalDescription/mods:internetMediaType[1], 'application/html') and $afterPages = ''">
							<xsl:value-of
								select="concat($u2, 'application/html' , $afterPages, $end)"
							/>
						</xsl:when>
						<xsl:when
							test="$afterPages = '' and $pages = '' and $onlinePages = '' and $terms = ''">
							<xsl:value-of select="concat($u2, $cntnt, $end)"/>
						</xsl:when>
						<xsl:when
							test="$afterPages != '' and $afterPages != $cntnt and ($pages != '' or $onlinePages != '')">
							<xsl:value-of select="concat($u2, $afterPages, $end)"/>
						</xsl:when>
					</xsl:choose>
				</xsl:otherwise>
			</xsl:choose>

			<xsl:choose>
				<xsl:when test="../mods:physicalDescription/mods:form">
					<xsl:if test="$set != '' and $set != 'print'">
						<xsl:value-of select="concat($u2, '')"/>
						<xsl:choose>
							<xsl:when test="$afterPages = ''">
								<xsl:text disable-output-escaping="yes">(</xsl:text>
							</xsl:when>
							<xsl:otherwise>
								<xsl:text disable-output-escaping="yes"> (</xsl:text>
							</xsl:otherwise>
						</xsl:choose>
						<xsl:for-each select="$set">
								<xsl:if test="(position() &lt; $count)">
									<xsl:value-of select="concat(., $del)"/>
								</xsl:if>
								<xsl:if test="(position() = $count)">
									<xsl:value-of select="concat(., ')', $end)"/>
								</xsl:if>
						</xsl:for-each>
					</xsl:if>
				</xsl:when>
			</xsl:choose>	
						
						
					
					
		</xsl:if>

	</xsl:template>

	<xsl:template match="mods:relatedItem[not(@*)]">

		<xsl:variable name="p" select="position()"/>
		<xsl:variable name="i" select="$p"/>
		<xsl:variable name="dLabel"
			select="../mods:relatedItem[$p]/mods:location/mods:url/@displayLabel"/>

		<xsl:choose>
			<xsl:when test="contains($dLabel, 'Inhaltstext')">
				<xsl:value-of select="concat($id, 'url -> Inhaltstext: ', ., $end)"/>
			</xsl:when>
			<xsl:when test="contains($dLabel, 'Inhaltsverzeichnis')">
				<xsl:value-of select="concat($id, 'url -> Inhaltsverzeichnis: ', ., $end)"/>
			</xsl:when>
		</xsl:choose>
	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'constituent']">

		<xsl:if
			test="mods:titleInfo/mods:title and $op != 'Skip' and not(mods:relatedItem[@type = 'otherVersion'])">
			<xsl:choose>
				<xsl:when test="../mods:titleInfo[@type = 'uniform']/mods:title">
					<xsl:value-of
						select="concat($n1, 'Contains: ', mods:titleInfo/mods:title, $end)"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="concat($op, mods:titleInfo/mods:title, $end)"/>
				</xsl:otherwise>
			</xsl:choose>

		</xsl:if>

	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'otherVersion']">

		<xsl:if test="mods:titleInfo/mods:title and $op != 'Skip'">
			<xsl:value-of select="concat($op, mods:titleInfo/mods:title, $end)"/>
		</xsl:if>

		<xsl:if test="mods:originInfo/mods:dateIssued and $c3 != 'Skip'">
			<xsl:value-of select="concat($c3, mods:originInfo/mods:dateIssued, $end)"/>
		</xsl:if>
		<xsl:if test="mods:originInfo/mods:publisher and $c5 != 'Skip'">
			<xsl:value-of select="concat($c5, mods:originInfo/mods:publisher, $end)"/>
		</xsl:if>
		<xsl:if test="mods:originInfo/mods:place/mods:placeTerm and $cy1 != 'Skip'">
			<xsl:value-of select="concat($cy1, mods:originInfo/mods:place/mods:placeTerm, $end)"/>
		</xsl:if>

		<xsl:if test="mods:language and $la2 != 'Skip'">
			<xsl:value-of select="concat($la2, mods:language/mods:languageTerm, $end)"/>
		</xsl:if>

	</xsl:template>


	<xsl:template match="mods:relatedItem[@type = 'series']">

		<xsl:if
			test="mods:titleInfo/mods:title and $c8 != 'Skip' and mods:titleInfo/mods:title != ''">
			<xsl:value-of select="concat($c8, mods:titleInfo/mods:title, $end)"/>
		</xsl:if>

		<xsl:if
			test="mods:titleInfo/mods:partNumber and $c0 != 'Skip' and mods:titleInfo/mods:partNumber != '' and not(preceding-sibling::mods:relatedItem[@type = 'series']/mods:titleInfo/mods:partNumber = mods:titleInfo/mods:partNumber)">
			<xsl:value-of select="concat($c0, mods:titleInfo/mods:partNumber, $end)"/>
		</xsl:if>


		<xsl:if test="mods:titleInfo[@type = 'abbreviated'] and $c9 != 'Skip'">
			<xsl:value-of select="concat($c8, mods:titleInfo/mods:title, $end)"/>
		</xsl:if>

	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'host']">


		<xsl:if test="mods:name[@type = 'corporate']/mods:namePart and $c41 != 'Skip'">
			<xsl:value-of select="concat($c41, mods:name[@type = 'corporate']/mods:namePart, $end)"
			/>
		</xsl:if>
		<xsl:if test="mods:name[@type = 'conference']/mods:namePart and $c42 != 'Skip'">
			<xsl:value-of select="concat($c42, mods:name[@type = 'conference']/mods:namePart, $end)"
			/>
		</xsl:if>
		<xsl:if test="not(mods:name[@type = 'corporate']/mods:namePart)">
			<xsl:value-of select="$emp"/>
		</xsl:if>
		<xsl:if test="not(mods:name[@type = 'conference']/mods:namePart)">
			<xsl:value-of select="$emp"/>
		</xsl:if>

		<xsl:if test="mods:titleInfo/mods:title">
			<xsl:value-of select="concat($jo, mods:titleInfo/mods:title, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:titleInfo/mods:title)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>

		<xsl:if test="mods:identifier">
			<!--<xsl:value-of select="concat($c1, mods:identifier, $end)"/>-->
		</xsl:if>


		<xsl:if test="mods:originInfo/mods:dateIssued">
			<xsl:value-of select="concat($py, mods:originInfo/mods:dateIssued, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:originInfo/mods:dateIssued)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>


		<xsl:if test="mods:originInfo/mods:publisher and $pb != 'Skip'">
			<xsl:value-of select="concat($pb, mods:originInfo/mods:publisher, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:originInfo/mods:publisher)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>

		<xsl:if test="mods:originInfo/mods:place/mods:placeTerm and $cy != 'Skip'">
			<xsl:value-of select="concat($cy, mods:originInfo/mods:place/mods:placeTerm, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:originInfo/mods:place/mods:placeTerm)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>

		<xsl:if test="mods:originInfo/mods:edition and $et != 'Skip'">
			<xsl:value-of select="concat($et, mods:originInfo/mods:edition, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:originInfo/mods:edition)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>

		<xsl:if test="mods:part/mods:detail[@type = 'volume']/mods:number">
			<xsl:value-of
				select="concat($vl, mods:part/mods:detail[@type = 'volume']/mods:number, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:part/mods:detail[@type = 'volume']/mods:number)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>

		<xsl:if test="mods:part/mods:detail[@type = 'number']/mods:number">
			<xsl:value-of
				select="concat($is, mods:part/mods:detail[@type = 'number']/mods:number, $end)"/>
		</xsl:if>

		<xsl:if test="not(mods:part/mods:detail[@type = 'number']/mods:number)">
			<!--<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>-->
		</xsl:if>

		<xsl:if test="mods:part/mods:extent[@unit = 'page']">
			<xsl:choose>
				<xsl:when test="mods:part/mods:extent[@unit = 'page']/mods:start or mods:part/mods:extent[@unit = 'page']/mods:end">
					<xsl:if test="mods:part/mods:extent[@unit = 'page']/mods:start != ''">
						<xsl:value-of select="concat($c6, mods:part/mods:extent[@unit = 'page']/mods:start)"/>
						<xsl:if test="mods:part/mods:extent[@unit = 'page']/mods:end != ''">
							<xsl:value-of select="concat(' - ', mods:part/mods:extent[@unit = 'page']/mods:end)"/>
						</xsl:if>
						<xsl:value-of select="$end"/>
					</xsl:if>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="concat($c6, mods:part/mods:extent[@unit = 'page'], $end)"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:if>

		<!--<xsl:if test="not(mods:part/mods:extent)">
			<xsl:if test="$output = 'CSV'">
				<xsl:value-of select="$emp"/>
			</xsl:if>
		</xsl:if>-->


	</xsl:template>

</xsl:stylesheet>
